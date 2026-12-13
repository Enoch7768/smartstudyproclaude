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
            $revision = (int) (db()->value('SELECT MAX(revision_number) FROM page_builder_component_revisions WHERE component_id = ?', [(int) $row['id']]) ?: 0);
            if ($revision < 1) {
                db()->execute('INSERT OR IGNORE INTO page_builder_component_revisions (component_id, revision_number, name, component_json, checksum, created_by, created_at) VALUES (?, 1, ?, ?, ?, NULL, ?)', [(int) $row['id'], (string) $row['name'], (string) $row['component_json'], (string) $row['checksum'], (string) $row['created_at']]);
                $revision = (int) (db()->value('SELECT MAX(revision_number) FROM page_builder_component_revisions WHERE component_id = ?', [(int) $row['id']]) ?: 1);
            }
            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'checksum' => (string) $row['checksum'],
                'revision' => $revision,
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

    private function ensureInitialRevision(array $row): int
    {
        $revision = (int) (db()->value('SELECT MAX(revision_number) FROM page_builder_component_revisions WHERE component_id = ?', [(int) $row['id']]) ?: 0);
        if ($revision > 0) return $revision;
        db()->execute('INSERT OR IGNORE INTO page_builder_component_revisions (component_id, revision_number, name, component_json, checksum, created_by, created_at) VALUES (?, 1, ?, ?, ?, ?, ?)', [(int) $row['id'], (string) $row['name'], (string) $row['component_json'], (string) $row['checksum'], $row['created_by'] ?? null, (string) $row['created_at']]);
        return (int) (db()->value('SELECT MAX(revision_number) FROM page_builder_component_revisions WHERE component_id = ?', [(int) $row['id']]) ?: 1);
    }

    public function find(int $id): ?array
    {
        if (array_key_exists($id, self::$cache)) return self::$cache[$id];
        $row = db()->one('SELECT id, name, component_json, checksum, created_at FROM page_builder_components WHERE id = ?', [$id]);
        if (!$row || !hash_equals((string) $row['checksum'], hash('sha256', (string) $row['component_json']))) return self::$cache[$id] = null;
        $node = json_decode((string) $row['component_json'], true);
        if (!is_array($node)) return self::$cache[$id] = null;
        $revision = $this->ensureInitialRevision($row);
        return self::$cache[$id] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'node' => $node, 'checksum' => (string) $row['checksum'], 'revision' => $revision, 'created_at' => $row['created_at']];
    }

    public function update(int $id, string $name, array $node, string $expectedChecksum, int $expectedRevision): array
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
        return db()->transaction(function () use ($id, $name, $node, $json, $checksum, $expectedChecksum, $expectedRevision): array {
            $current = db()->one('SELECT id, name, component_json, checksum, created_by, created_at FROM page_builder_components WHERE id = ?', [$id]);
            if (!$current) throw new RuntimeException('The shared component could not be found.', 404);
            $currentRevision = $this->ensureInitialRevision($current);
            if ($currentRevision !== $expectedRevision || !hash_equals((string) $current['checksum'], $expectedChecksum)) throw new RuntimeException('This shared component changed elsewhere. Reload it before saving.', 409);
            $nextRevision = $currentRevision + 1;
            $changed = db()->execute('UPDATE page_builder_components SET name = ?, component_json = ?, checksum = ? WHERE id = ? AND checksum = ?', [$name, $json, $checksum, $id, $expectedChecksum]);
            if ($changed !== 1) throw new RuntimeException('This shared component changed elsewhere. Reload it before saving.', 409);
            db()->insert('page_builder_component_revisions', [
                'component_id' => $id,
                'revision_number' => $nextRevision,
                'name' => $name,
                'component_json' => $json,
                'checksum' => $checksum,
                'created_by' => auth()->id(),
                'created_at' => Clock::nowUtc(),
            ]);
            db()->execute('DELETE FROM page_builder_component_revisions WHERE component_id = ? AND revision_number NOT IN (SELECT revision_number FROM page_builder_component_revisions WHERE component_id = ? ORDER BY revision_number DESC LIMIT 50)', [$id, $id]);
            self::$cache[$id] = ['id' => $id, 'name' => $name, 'node' => $node, 'checksum' => $checksum, 'revision' => $nextRevision];
            return self::$cache[$id];
        });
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
        $now = Clock::nowUtc();
        $checksum = hash('sha256', $json);
        $id = db()->transaction(function () use ($name, $json, $checksum, $userId, $now): int {
            $componentId = db()->insert('page_builder_components', [
                'name' => $name,
                'component_json' => $json,
                'checksum' => $checksum,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            db()->insert('page_builder_component_revisions', [
                'component_id' => $componentId,
                'revision_number' => 1,
                'name' => $name,
                'component_json' => $json,
                'checksum' => $checksum,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            return $componentId;
        });
        self::$cache[$id] = ['id' => $id, 'name' => $name, 'node' => $node, 'checksum' => $checksum, 'revision' => 1];
        return ['id' => $id, 'name' => $name, 'node' => $node, 'checksum' => $checksum, 'revision' => 1];
    }

    public function history(int $id): array
    {
        if (!$this->find($id)) throw new RuntimeException('The shared component could not be found.', 404);
        return db()->all('SELECT revision_number AS revision, name, checksum, created_at FROM page_builder_component_revisions WHERE component_id = ? ORDER BY revision_number DESC LIMIT 50', [$id]);
    }

    public function restore(int $id, int $revision, string $expectedChecksum, int $expectedRevision): array
    {
        $row = db()->one('SELECT name, component_json FROM page_builder_component_revisions WHERE component_id = ? AND revision_number = ?', [$id, $revision]);
        if (!$row) throw new RuntimeException('The selected shared section revision is no longer available.', 404);
        $node = json_decode((string) $row['component_json'], true);
        if (!is_array($node)) throw new RuntimeException('The selected shared section revision could not be read.', 500);
        return $this->update($id, (string) $row['name'], $node, $expectedChecksum, $expectedRevision);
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
        $deleted = db()->transaction(function () use ($id): int {
            db()->execute('DELETE FROM page_builder_component_revisions WHERE component_id = ?', [$id]);
            return db()->execute('DELETE FROM page_builder_components WHERE id = ?', [$id]);
        });
        if ($deleted !== 1) {
            throw new RuntimeException('The saved section could not be found.', 404);
        }
        unset(self::$cache[$id]);
    }
}
