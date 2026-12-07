<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Support\Clock;
use RuntimeException;

final class BuilderComponentService
{
    public function list(): array
    {
        $rows = db()->all('SELECT id, name, component_json, checksum, created_at FROM page_builder_components ORDER BY name COLLATE NOCASE ASC, id DESC LIMIT 50');
        return array_map(static function (array $row): array {
            $node = hash_equals((string) $row['checksum'], hash('sha256', (string) $row['component_json'])) ? json_decode($row['component_json'], true) : null;
            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'node' => is_array($node) ? $node : null,
                'created_at' => $row['created_at'],
            ];
        }, $rows);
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
        return ['id' => $id, 'name' => $name, 'node' => $node];
    }

    public function delete(int $id): void
    {
        $deleted = db()->execute('DELETE FROM page_builder_components WHERE id = ?', [$id]);
        if ($deleted !== 1) {
            throw new RuntimeException('The saved section could not be found.', 404);
        }
    }
}
