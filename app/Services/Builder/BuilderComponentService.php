<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Support\Clock;
use RuntimeException;

final class BuilderComponentService
{
    private static array $cache = [];
    public function list(): array
    {
        $rows = db()->all('SELECT id, name, component_json, checksum, created_at FROM page_builder_components ORDER BY name COLLATE NOCASE ASC, id DESC LIMIT 50');
        return array_map(static function (array $row): array {
            $node = hash_equals((string) $row['checksum'], hash('sha256', (string) $row['component_json'])) ? json_decode($row['component_json'], true) : null;
            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'checksum' => (string) $row['checksum'],
                'node' => is_array($node) ? $node : null,
                'created_at' => $row['created_at'],
            ];
        }, $rows);
    }

    private function containsSharedReference(array $node): bool
    {
        if (($node['type'] ?? '') === 'shared-component') return true;
        foreach ((array) ($node['children'] ?? []) as $child) if (is_array($child) && $this->containsSharedReference($child)) return true;
        return false;
    }

    public function find(int $id): ?array
    {
        if (array_key_exists($id, self::$cache)) return self::$cache[$id];
        $row = db()->one('SELECT id, name, component_json, checksum, created_at FROM page_builder_components WHERE id = ?', [$id]);
        if (!$row || !hash_equals((string) $row['checksum'], hash('sha256', (string) $row['component_json']))) return self::$cache[$id] = null;
        $node = json_decode((string) $row['component_json'], true);
        if (!is_array($node)) return self::$cache[$id] = null;
        return self::$cache[$id] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'node' => $node, 'checksum' => (string) $row['checksum'], 'created_at' => $row['created_at']];
    }

    public function update(int $id, string $name, array $node, string $expectedChecksum): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) throw new RuntimeException('A shared section name must be between 2 and 100 characters.', 422);
        if (($node['type'] ?? null) !== 'section') throw new RuntimeException('Only a complete section can be saved as a shared component.', 422);
        if ($this->containsSharedReference($node)) throw new RuntimeException('A shared section cannot contain another shared section. Insert linked sections on the page instead.', 422);
        $errors = DocumentSchema::validate(['schema_version' => DocumentSchema::VERSION, 'theme' => ['tokens' => []], 'nodes' => [$node]]);
        if ($errors) throw new RuntimeException(implode(' ', $errors), 422);
        $json = json_encode($node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || strlen($json) > 524288) throw new RuntimeException('The shared section could not be saved or exceeds 512 KB.', 422);
        $checksum = hash('sha256', $json);
        $changed = db()->execute('UPDATE page_builder_components SET name = ?, component_json = ?, checksum = ? WHERE id = ? AND checksum = ?', [$name, $json, $checksum, $id, $expectedChecksum]);
        if ($changed !== 1) {
            if (!db()->value('SELECT 1 FROM page_builder_components WHERE id = ?', [$id])) throw new RuntimeException('The shared component could not be found.', 404);
            throw new RuntimeException('This shared component changed elsewhere. Reload it before saving.', 409);
        }
        self::$cache[$id] = ['id' => $id, 'name' => $name, 'node' => $node, 'checksum' => $checksum];
        return self::$cache[$id];
    }

    public function create(string $name, array $node, ?int $userId): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new RuntimeException('A saved section name must be between 2 and 100 characters.', 422);
        }
        if (($node['type'] ?? null) !== 'section') {
            throw new RuntimeException('Only a complete section can be saved to the reusable section library.', 422);
        }
        if ($this->containsSharedReference($node)) throw new RuntimeException('A shared section cannot contain another shared section. Insert linked sections on the page instead.', 422);
        $document = ['schema_version' => DocumentSchema::VERSION, 'theme' => ['tokens' => []], 'nodes' => [$node]];
        $errors = DocumentSchema::validate($document);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors), 422);
        }
        $json = json_encode($node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new RuntimeException('The section could not be saved.', 422);
        }
        if (strlen($json) > 524288) {
            throw new RuntimeException('A saved section cannot exceed 512 KB.', 422);
        }
        $id = db()->insert('page_builder_components', [
            'name' => $name,
            'component_json' => $json,
            'checksum' => hash('sha256', $json),
            'created_by' => $userId,
            'created_at' => Clock::nowUtc(),
        ]);
        self::$cache[$id] = ['id' => $id, 'name' => $name, 'node' => $node, 'checksum' => hash('sha256', $json)];
        return ['id' => $id, 'name' => $name, 'node' => $node];
    }

    private function containsReference(array $nodes, int $id): bool
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) continue;
            if (($node['type'] ?? '') === 'shared-component' && (int) ($node['props']['componentId'] ?? 0) === $id) return true;
            if ($this->containsReference((array) ($node['children'] ?? []), $id)) return true;
        }
        return false;
    }

    public function delete(int $id): void
    {
        $rows = db()->all('SELECT document_json FROM page_builder_documents');
        foreach ($rows as $row) {
            $document = json_decode((string) $row['document_json'], true);
            if (is_array($document) && $this->containsReference((array) ($document['nodes'] ?? []), $id)) {
                throw new RuntimeException('This shared section is used by one or more pages. Remove its linked instances before deleting it.', 409);
            }
        }
        $deleted = db()->execute('DELETE FROM page_builder_components WHERE id = ?', [$id]);
        if ($deleted !== 1) {
            throw new RuntimeException('The saved section could not be found.', 404);
        }
        unset(self::$cache[$id]);
    }
}
