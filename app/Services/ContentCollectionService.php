<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use RuntimeException;

final class ContentCollectionService
{
    private const FIELD_TYPES = ['text', 'textarea', 'number', 'url', 'date', 'boolean'];

    public function list(bool $includeDraft = true): array
    {
        $where = $includeDraft ? '' : "WHERE c.status = 'published'";
        $rows = db()->all("SELECT c.*, (SELECT COUNT(*) FROM content_entries e WHERE e.collection_id = c.id) AS entry_count FROM content_collections c {$where} ORDER BY c.name COLLATE NOCASE, c.id");
        foreach ($rows as &$row) $row['fields'] = json_decode((string) $row['fields_json'], true) ?: [];
        unset($row);
        return $rows;
    }

    public function find(int $id): ?array
    {
        $row = db()->one('SELECT * FROM content_collections WHERE id = ?', [$id]);
        if (!$row) return null;
        $row['fields'] = json_decode((string) $row['fields_json'], true) ?: [];
        return $row;
    }

    public function create(array $data, ?int $userId): int
    {
        [$name, $slug, $description, $fields, $status] = $this->validateCollection($data);
        $now = Clock::nowUtc();
        return db()->insert('content_collections', [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'fields_json' => json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'status' => $status,
            'created_by' => $userId,
            'updated_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function update(int $id, array $data, ?int $userId): void
    {
        if (!$this->find($id)) throw new RuntimeException('Collection not found.', 404);
        [$name, $slug, $description, $fields, $status] = $this->validateCollection($data);
        db()->update('content_collections', [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'fields_json' => json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'status' => $status,
            'updated_by' => $userId,
            'updated_at' => Clock::nowUtc(),
        ], 'id = ?', [$id]);
    }

    public function delete(int $id): void
    {
        db()->execute('DELETE FROM content_collections WHERE id = ?', [$id]);
    }

    public function entries(int $collectionId, bool $includeDraft = true): array
    {
        $collection = $this->find($collectionId);
        if (!$collection) throw new RuntimeException('Collection not found.', 404);
        $status = $includeDraft ? '' : " AND status = 'published'";
        $rows = db()->all("SELECT * FROM content_entries WHERE collection_id = ?{$status} ORDER BY sort_order, id DESC", [$collectionId]);
        foreach ($rows as &$row) $row['fields'] = json_decode((string) $row['content_json'], true) ?: [];
        unset($row);
        return $rows;
    }

    public function saveEntry(int $collectionId, ?int $entryId, array $data, ?int $userId): int
    {
        $collection = $this->find($collectionId);
        if (!$collection) throw new RuntimeException('Collection not found.', 404);
        $title = trim((string) ($data['title'] ?? ''));
        $rawSlug = trim((string) ($data['slug'] ?? ''));
        $slug = $this->slug($rawSlug !== '' ? $rawSlug : $title);
        $summary = trim((string) ($data['summary'] ?? ''));
        $status = in_array($data['status'] ?? 'draft', ['draft', 'published'], true) ? (string) $data['status'] : 'draft';
        if (mb_strlen($title) < 2 || mb_strlen($title) > 160) throw new RuntimeException('Entry title must be between 2 and 160 characters.');
        if ($slug === '' || mb_strlen($slug) > 100) throw new RuntimeException('Entry URL is invalid.');
        if (mb_strlen($summary) > 240) throw new RuntimeException('Entry summary must be 240 characters or fewer.');
        $values = (array) ($data['fields'] ?? []);
        $clean = [];
        foreach ($collection['fields'] as $field) {
            $id = (string) $field['id'];
            $value = $values[$id] ?? '';
            if (($field['type'] ?? '') === 'boolean') {
                $value = in_array($value, [true, 1, '1', 'on', 'true'], true);
                if (!empty($field['required']) && !$value) throw new RuntimeException($field['label'] . ' must be enabled.');
            } else {
                if (!is_scalar($value)) throw new RuntimeException('A collection field contains an invalid value.');
                $value = trim((string) $value);
                if (mb_strlen($value) > 4000) throw new RuntimeException($field['label'] . ' is too long.');
                if (!empty($field['required']) && $value === '') throw new RuntimeException($field['label'] . ' is required.');
                if ($value !== '' && $field['type'] === 'number' && !is_numeric($value)) throw new RuntimeException($field['label'] . ' must be a number.');
                if ($value !== '' && $field['type'] === 'url' && (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true))) throw new RuntimeException($field['label'] . ' must be a valid HTTP or HTTPS URL.');
                if ($value !== '' && $field['type'] === 'date') {
                    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) throw new RuntimeException($field['label'] . ' must be a valid date.');
                }
            }
            $clean[$id] = $value;
        }
        $json = json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) throw new RuntimeException('Collection entry could not be encoded.');
        $now = Clock::nowUtc();
        $publishedAt = $status === 'published' ? $now : null;
        if ($entryId) {
            $existing = db()->one('SELECT id FROM content_entries WHERE id = ? AND collection_id = ?', [$entryId, $collectionId]);
            if (!$existing) throw new RuntimeException('Entry not found.', 404);
            db()->update('content_entries', [
                'title' => $title, 'slug' => $slug, 'summary' => $summary, 'content_json' => $json,
                'status' => $status, 'published_at' => $publishedAt, 'updated_by' => $userId, 'updated_at' => $now,
            ], 'id = ? AND collection_id = ?', [$entryId, $collectionId]);
            return $entryId;
        }
        return db()->insert('content_entries', [
            'collection_id' => $collectionId, 'title' => $title, 'slug' => $slug, 'summary' => $summary,
            'content_json' => $json, 'status' => $status, 'sort_order' => (int) db()->value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM content_entries WHERE collection_id = ?', [$collectionId]),
            'published_at' => $publishedAt, 'created_by' => $userId, 'updated_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function publishedItems(int $collectionId, int $limit = 12): array
    {
        $limit = max(1, min(100, $limit));
        $collection = db()->one("SELECT id, name, slug, fields_json FROM content_collections WHERE id = ? AND status = 'published'", [$collectionId]);
        if (!$collection) return [];
        $rows = db()->all("SELECT id, title, slug, summary, content_json FROM content_entries WHERE collection_id = ? AND status = 'published' ORDER BY sort_order, published_at DESC, id DESC LIMIT {$limit}", [$collectionId]);
        foreach ($rows as &$row) $row['fields'] = json_decode((string) $row['content_json'], true) ?: [];
        unset($row);
        return $rows;
    }

    public function publishedCollection(string $slug): ?array
    {
        $collection = db()->one("SELECT * FROM content_collections WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$collection) return null;
        $collection['fields'] = json_decode((string) $collection['fields_json'], true) ?: [];
        $collection['entries'] = $this->publishedItems((int) $collection['id'], 100);
        return $collection;
    }

    public function publishedEntry(string $collectionSlug, string $entrySlug): ?array
    {
        $row = db()->one("SELECT e.*, c.name AS collection_name, c.slug AS collection_slug, c.fields_json FROM content_entries e JOIN content_collections c ON c.id = e.collection_id WHERE c.slug = ? AND c.status = 'published' AND e.slug = ? AND e.status = 'published'", [$collectionSlug, $entrySlug]);
        if (!$row) return null;
        $row['fields'] = json_decode((string) $row['content_json'], true) ?: [];
        $row['field_schema'] = json_decode((string) $row['fields_json'], true) ?: [];
        return $row;
    }

    private function validateCollection(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $rawSlug = trim((string) ($data['slug'] ?? ''));
        $slug = $this->slug($rawSlug !== '' ? $rawSlug : $name);
        $description = trim((string) ($data['description'] ?? ''));
        $status = in_array($data['status'] ?? 'published', ['draft', 'published'], true) ? (string) $data['status'] : 'draft';
        $fields = (array) ($data['fields'] ?? []);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) throw new RuntimeException('Collection name must be between 2 and 80 characters.');
        if ($slug === '' || mb_strlen($slug) > 80) throw new RuntimeException('Collection URL is invalid.');
        if (mb_strlen($description) > 300) throw new RuntimeException('Collection description must be 300 characters or fewer.');
        if (!array_is_list($fields) || count($fields) > 20) throw new RuntimeException('A collection can contain up to 20 fields.');
        $seen = [];
        foreach ($fields as $field) {
            $id = is_array($field) ? (string) ($field['id'] ?? '') : '';
            if (!is_array($field) || !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $id) || isset($seen[$id])
                || !is_string($field['label'] ?? null) || trim($field['label']) === '' || mb_strlen($field['label']) > 60
                || !in_array($field['type'] ?? '', self::FIELD_TYPES, true)
                || (isset($field['required']) && !is_bool($field['required']))) {
                throw new RuntimeException('A collection field definition is invalid.');
            }
            $seen[$id] = true;
        }
        return [$name, $slug, $description, $fields, $status];
    }

    private function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }
}
