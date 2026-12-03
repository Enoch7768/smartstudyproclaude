<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class PageService
{
    public const RESERVED = [
        'admin', 'dashboard', 'login', 'logout', 'register', 'forgot-password', 'reset-password', 'courses', 'products', 'cart', 'checkout',
        'learn', 'api', 'media', 'assets', 'verify', 'payments', 'files', 'health', 'home', 'verify-email', 'orders', 'certificates', 'robots.txt',
    ];

    public function find(int $id): ?array
    {
        return db()->one('SELECT * FROM pages WHERE id = ?', [$id]);
    }

    public function findPublished(string $slug): ?array
    {
        return db()->one("SELECT * FROM pages WHERE slug = ? AND status = 'published' AND published_revision_id IS NOT NULL", [$slug]);
    }

    public function home(): ?array
    {
        return db()->one("SELECT * FROM pages WHERE page_type = 'home' AND status = 'published' AND published_revision_id IS NOT NULL LIMIT 1");
    }

    public function publishedContent(array $page): array
    {
        $revision = db()->one('SELECT content_snapshot_json FROM page_revisions WHERE id = ?', [$page['published_revision_id']]);
        $snapshot = $revision ? json_decode($revision['content_snapshot_json'], true) : null;
        return is_array($snapshot) ? $snapshot : ['blocks' => []];
    }

    public function draftBlocks(int $pageId): array
    {
        $rows = db()->all('SELECT * FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$pageId]);
        foreach ($rows as &$row) {
            $row['content'] = json_decode($row['content_json'], true) ?: [];
        }
        return $rows;
    }

    public function draftForRender(int $pageId): array
    {
        return array_map(fn ($b) => ['type' => $b['block_type'], 'content' => $b['content']], $this->draftBlocks($pageId));
    }

    public function listAll(): array
    {
        return db()->all('SELECT p.*, (SELECT COUNT(*) FROM page_blocks b WHERE b.page_id = p.id) AS block_count FROM pages p ORDER BY CASE page_type WHEN \'home\' THEN 0 ELSE 1 END, title');
    }

    public function uniqueSlug(string $slug, ?int $exceptId = null): string
    {
        $base = $slug;
        $i = 2;
        while (db()->value('SELECT 1 FROM pages WHERE slug = ?' . ($exceptId ? ' AND id != ?' : ''), $exceptId ? [$slug, $exceptId] : [$slug])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function create(string $title, string $slug, string $type = 'page'): int
    {
        if (in_array($slug, self::RESERVED, true) && $type !== 'home') {
            throw new RuntimeException('This address is reserved by the application.');
        }
        $now = Clock::nowUtc();
        return db()->insert('pages', [
            'public_id' => Str::publicId(),
            'title' => $title,
            'slug' => $slug,
            'page_type' => $type,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function updateMeta(int $id, array $data): void
    {
        $data['updated_at'] = Clock::nowUtc();
        db()->update('pages', $data, 'id = ?', [$id]);
    }

    public function addBlock(int $pageId, string $type, ?array $content = null): int
    {
        if (!BlockRegistry::exists($type)) {
            throw new RuntimeException('Unknown block type.');
        }
        $position = (int) db()->value('SELECT COALESCE(MAX(position), -1) + 1 FROM page_blocks WHERE page_id = ?', [$pageId]);
        $now = Clock::nowUtc();
        $id = db()->insert('page_blocks', [
            'page_id' => $pageId,
            'block_type' => $type,
            'content_json' => json_encode($content ?? BlockRegistry::defaults($type), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'position' => $position,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->touch($pageId);
        return $id;
    }

    public function updateBlock(int $pageId, int $blockId, array $input): array
    {
        $block = db()->one('SELECT * FROM page_blocks WHERE id = ? AND page_id = ?', [$blockId, $pageId]);
        if (!$block) {
            throw new RuntimeException('Block not found.');
        }
        [$clean, $errors] = BlockRegistry::sanitize($block['block_type'], $input);
        if ($errors) {
            return $errors;
        }
        db()->update('page_blocks', ['content_json' => json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => Clock::nowUtc()], 'id = ?', [$blockId]);
        $this->touch($pageId);
        return [];
    }

    public function moveBlock(int $pageId, int $blockId, string $direction): void
    {
        $blocks = db()->all('SELECT id FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$pageId]);
        $ids = array_column($blocks, 'id');
        $index = array_search($blockId, $ids, false);
        if ($index === false) {
            return;
        }
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swap < 0 || $swap >= count($ids)) {
            return;
        }
        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        db()->transaction(function (Database $db) use ($ids, $pageId) {
            foreach ($ids as $pos => $id) {
                $db->run('UPDATE page_blocks SET position = ? WHERE id = ? AND page_id = ?', [$pos, $id, $pageId]);
            }
        });
        $this->touch($pageId);
    }

    public function deleteBlock(int $pageId, int $blockId): void
    {
        db()->run('DELETE FROM page_blocks WHERE id = ? AND page_id = ?', [$blockId, $pageId]);
        $this->touch($pageId);
    }

    public function publish(int $pageId, ?int $userId): int
    {
        $page = $this->find($pageId);
        if (!$page) {
            throw new RuntimeException('Page not found.');
        }
        $blocks = $this->draftForRender($pageId);
        if (!$blocks) {
            throw new RuntimeException('Add at least one block before publishing.');
        }
        return (int) db()->transaction(function (Database $db) use ($page, $blocks, $userId) {
            $number = (int) $db->value('SELECT COALESCE(MAX(revision_number), 0) + 1 FROM page_revisions WHERE page_id = ?', [$page['id']]);
            $now = Clock::nowUtc();
            $revisionId = $db->insert('page_revisions', [
                'page_id' => $page['id'],
                'revision_number' => $number,
                'content_snapshot_json' => json_encode([
                    'title' => $page['title'],
                    'seo_title' => $page['seo_title'],
                    'seo_description' => $page['seo_description'],
                    'blocks' => $blocks,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_published' => 1,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            $db->update('pages', ['status' => 'published', 'published_revision_id' => $revisionId, 'published_at' => $now, 'updated_at' => $now], 'id = ?', [$page['id']]);
            return $revisionId;
        });
    }

    public function unpublish(int $pageId): void
    {
        $page = $this->find($pageId);
        if ($page && $page['page_type'] === 'home') {
            throw new RuntimeException('The homepage cannot be unpublished.');
        }
        db()->update('pages', ['status' => 'draft', 'updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
    }

    public function revisions(int $pageId): array
    {
        return db()->all('SELECT id, revision_number, created_at, created_by, is_published FROM page_revisions WHERE page_id = ? ORDER BY revision_number DESC LIMIT 30', [$pageId]);
    }

    public function restore(int $pageId, int $revisionId): void
    {
        $revision = db()->one('SELECT * FROM page_revisions WHERE id = ? AND page_id = ?', [$revisionId, $pageId]);
        if (!$revision) {
            throw new RuntimeException('Revision not found.');
        }
        $snapshot = json_decode($revision['content_snapshot_json'], true);
        db()->transaction(function (Database $db) use ($pageId, $snapshot) {
            $db->run('DELETE FROM page_blocks WHERE page_id = ?', [$pageId]);
            foreach (($snapshot['blocks'] ?? []) as $i => $block) {
                if (!BlockRegistry::exists($block['type'] ?? '')) {
                    continue;
                }
                $now = Clock::nowUtc();
                $db->insert('page_blocks', [
                    'page_id' => $pageId,
                    'block_type' => $block['type'],
                    'content_json' => json_encode($block['content'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'position' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
        $this->touch($pageId);
    }

    public function delete(int $pageId): void
    {
        $page = $this->find($pageId);
        if ($page && $page['page_type'] === 'home') {
            throw new RuntimeException('The homepage cannot be deleted.');
        }
        db()->run('DELETE FROM pages WHERE id = ?', [$pageId]);
    }

    private function touch(int $pageId): void
    {
        db()->update('pages', ['updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
    }
}
