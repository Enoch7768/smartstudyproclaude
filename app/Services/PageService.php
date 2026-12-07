<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Services\Builder\PublishedPageService;
use App\Support\Str;
use RuntimeException;

final class PageService
{
    public const RESERVED = [
        'admin', 'dashboard', 'login', 'logout', 'register', 'forgot-password', 'reset-password', 'courses', 'products', 'cart', 'checkout',
        'learn', 'api', 'media', 'assets', 'verify', 'payments', 'files', 'health', 'home', 'verify-email', 'orders', 'certificates', 'robots.txt', 'sitemap.xml',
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
        if (!is_array($snapshot)) {
            return ['blocks' => []];
        }
        if (isset($snapshot['blocks']) && is_array($snapshot['blocks'])) {
            foreach ($snapshot['blocks'] as $index => &$block) {
                $reusableId = (int) ($block['reusable_id'] ?? 0);
                if ($reusableId < 1) {
                    continue;
                }
                $shared = db()->one('SELECT content_json FROM reusable_content_blocks WHERE id = ?', [$reusableId]);
                if ($shared) {
                    $block['content'] = json_decode($shared['content_json'], true) ?: [];
                } else {
                    $detached = db()->one('SELECT content_json FROM page_blocks WHERE page_id = ? AND position = ? AND reusable_block_id IS NULL AND block_type = ?', [(int) $page['id'], $index, (string) ($block['type'] ?? '')]);
                    if ($detached) {
                        $block['content'] = json_decode($detached['content_json'], true) ?: [];
                    }
                }
            }
            unset($block);
        }
        return $snapshot;
    }

    public function draftBlocks(int $pageId): array
    {
        $rows = db()->all('SELECT pb.*, r.name AS reusable_name, r.content_json AS reusable_content_json FROM page_blocks pb LEFT JOIN reusable_content_blocks r ON r.id = pb.reusable_block_id WHERE pb.page_id = ? ORDER BY pb.position, pb.id', [$pageId]);
        foreach ($rows as &$row) {
            $json = $row['reusable_content_json'] ?? $row['content_json'];
            $row['content'] = json_decode($json, true) ?: [];
        }
        return $rows;
    }

    public function draftForRender(int $pageId): array
    {
        return array_map(fn ($b) => [
            'id' => (int) $b['id'],
            'type' => $b['block_type'],
            'content' => $b['content'],
            'reusable_id' => $b['reusable_block_id'] ? (int) $b['reusable_block_id'] : null,
        ], $this->draftBlocks($pageId));
    }

    public function reusableBlocks(): array
    {
        return db()->all('SELECT r.*, COUNT(pb.id) AS usage_count FROM reusable_content_blocks r LEFT JOIN page_blocks pb ON pb.reusable_block_id = r.id GROUP BY r.id ORDER BY r.name COLLATE NOCASE, r.id');
    }

    public function saveAsReusable(int $pageId, int $blockId, string $name, ?int $userId): int
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new RuntimeException('Give the reusable block a name between 2 and 100 characters.');
        }
        $block = db()->one('SELECT * FROM page_blocks WHERE id = ? AND page_id = ?', [$blockId, $pageId]);
        if (!$block) {
            throw new RuntimeException('Block not found.');
        }
        $this->beginDraftChange($pageId);
        $now = Clock::nowUtc();
        if (!empty($block['reusable_block_id'])) {
            db()->update('reusable_content_blocks', ['name' => $name, 'updated_by' => $userId, 'updated_at' => $now], 'id = ?', [$block['reusable_block_id']]);
            $this->touch($pageId);
            $this->finishDraftChange($pageId);
            return (int) $block['reusable_block_id'];
        }
        $id = db()->insert('reusable_content_blocks', [
            'public_id' => Str::publicId(),
            'name' => $name,
            'block_type' => $block['block_type'],
            'content_json' => $block['content_json'],
            'created_by' => $userId,
            'updated_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        db()->update('page_blocks', ['reusable_block_id' => $id, 'updated_at' => $now], 'id = ? AND page_id = ?', [$blockId, $pageId]);
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
        return $id;
    }

    public function addReusableBlock(int $pageId, int $reusableId): int
    {
        $shared = db()->one('SELECT * FROM reusable_content_blocks WHERE id = ?', [$reusableId]);
        if (!$shared || !BlockRegistry::exists($shared['block_type'])) {
            throw new RuntimeException('Reusable block not found.');
        }
        $this->beginDraftChange($pageId);
        $position = (int) db()->value('SELECT COALESCE(MAX(position), -1) + 1 FROM page_blocks WHERE page_id = ?', [$pageId]);
        $now = Clock::nowUtc();
        $id = db()->insert('page_blocks', [
            'page_id' => $pageId,
            'block_type' => $shared['block_type'],
            'content_json' => $shared['content_json'],
            'reusable_block_id' => $reusableId,
            'position' => $position,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
        return $id;
    }

    public function deleteReusableBlock(int $reusableId): void
    {
        $pageIds = array_map('intval', array_column(db()->all('SELECT DISTINCT page_id FROM page_blocks WHERE reusable_block_id = ?', [$reusableId]), 'page_id'));
        foreach ($pageIds as $pageId) $this->beginDraftChange($pageId);
        db()->run('DELETE FROM reusable_content_blocks WHERE id = ?', [$reusableId]);
        foreach ($pageIds as $pageId) $this->finishDraftChange($pageId);
    }

    public function templates(): array
    {
        return [
            'blank' => ['label' => 'Blank canvas', 'description' => 'Start with an empty page and build it section by section.', 'blocks' => []],
            'about' => ['label' => 'About and story', 'description' => 'Introduce the mission, explain the approach and guide visitors to the next step.', 'blocks' => [
                ['hero', ['eyebrow' => 'ABOUT SMARTSTUDYPRO', 'heading' => 'Helping students move from questions to understanding', 'subheading' => 'Introduce the company’s purpose, educational approach and commitment to student progress.']],
                ['text', ['heading' => 'Why we exist', 'body' => 'Explain the learning needs SmartStudyPro aims to address and the kind of support students can expect.']],
                ['text', ['heading' => 'Our mission and vision', 'body' => 'Describe the learning outcomes and future you are working towards.']],
                ['features', ['heading' => 'The principles behind our work', 'intro' => 'Show the values that guide academic support, practical learning and student development.']],
                ['cta', ['heading' => 'Explore what is available', 'text' => 'Help visitors find a suitable course or contact the team with a question.', 'button_label' => 'Explore Courses', 'button_url' => '/courses']],
            ]],
            'course' => ['label' => 'Course landing', 'description' => 'A focused course discovery page with benefits, catalogue and questions.', 'blocks' => [
                ['hero', ['eyebrow' => 'LEARN SOMETHING NEW', 'heading' => 'Build a skill that moves you forward', 'subheading' => 'Introduce the learning outcome and who this course is for.', 'primary_label' => 'Browse courses', 'primary_url' => '/courses']],
                ['features', ['heading' => 'What you will gain', 'intro' => 'Describe the outcomes learners can expect.']],
                ['courses', ['heading' => 'Explore courses', 'intro' => 'Choose a course that matches your next goal.', 'count' => '3']],
                ['faq', ['heading' => 'Before you begin']],
                ['cta', ['heading' => 'Start learning today', 'text' => 'Choose your next learning step.', 'button_label' => 'View courses', 'button_url' => '/courses']],
            ]],
            'resources' => ['label' => 'Products landing', 'description' => 'Showcase educational products and explain how they support learning.', 'blocks' => [
                ['hero', ['eyebrow' => 'EDUCATIONAL PRODUCTS', 'heading' => 'Useful materials for learning and practice', 'subheading' => 'Introduce the books, guides and learning materials available in the product catalogue.', 'primary_label' => 'Browse Products', 'primary_url' => '/products']],
                ['products', ['heading' => 'Explore Products', 'intro' => 'Browse educational products currently available.', 'count' => '6']],
                ['text', ['heading' => 'Choose the access that suits you', 'body' => 'Explain whether each product is available to read online, download or receive as a physical item.']],
                ['cta', ['heading' => 'Explore the product catalogue', 'button_label' => 'Browse Products', 'button_url' => '/products']],
            ]],
            'faq' => ['label' => 'Help and FAQ', 'description' => 'Answer common questions and provide a direct support route.', 'blocks' => [
                ['hero', ['eyebrow' => 'HELP CENTRE', 'heading' => 'How can we help?', 'subheading' => 'Find clear answers to common questions.']],
                ['faq', ['heading' => 'Frequently asked questions']],
                ['contact', ['heading' => 'Still need help?', 'intro' => 'Send the team a message and we will help you find an answer.']],
            ]],
            'contact' => ['label' => 'Contact page', 'description' => 'Give visitors a clear way to reach the team.', 'blocks' => [
                ['hero', ['eyebrow' => 'GET IN TOUCH', 'heading' => 'Let’s talk about your next step', 'subheading' => 'Tell visitors how to reach the team.']],
                ['contact', ['heading' => 'Send us a message', 'intro' => 'Share your question and the team will get back to you.']],
            ]],
        ];
    }

    public function applyTemplate(int $pageId, string $template): void
    {
        $definition = $this->templates()[$template] ?? null;
        if (!$definition) {
            throw new RuntimeException('Page template not found.');
        }
        foreach ($definition['blocks'] as [$type, $content]) {
            $this->addBlock($pageId, $type, $content);
        }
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
        $this->beginDraftChange($id);
        $data['updated_at'] = Clock::nowUtc();
        db()->update('pages', $data, 'id = ?', [$id]);
        $this->finishDraftChange($id);
    }

    public function addBlock(int $pageId, string $type, ?array $content = null): int
    {
        if (!BlockRegistry::exists($type)) {
            throw new RuntimeException('Unknown block type.');
        }
        $this->beginDraftChange($pageId);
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
        $this->finishDraftChange($pageId);
        return $id;
    }

    public function replaceBlocks(int $pageId, array $blocks): void
    {
        if (!$this->find($pageId)) {
            throw new RuntimeException('Page not found.');
        }
        foreach ($blocks as $block) {
            if (!isset($block[0], $block[1]) || !BlockRegistry::exists((string) $block[0]) || !is_array($block[1])) {
                throw new RuntimeException('The replacement page content is invalid.');
            }
        }
        $this->beginDraftChange($pageId);
        $now = Clock::nowUtc();
        db()->transaction(function (Database $db) use ($pageId, $blocks, $now) {
            $db->run('DELETE FROM page_blocks WHERE page_id = ?', [$pageId]);
            foreach ($blocks as $position => [$type, $content]) {
                $db->insert('page_blocks', [
                    'page_id' => $pageId,
                    'block_type' => (string) $type,
                    'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'position' => $position,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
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
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $historyPages = !empty($block['reusable_block_id'])
            ? array_map('intval', array_column(db()->all('SELECT DISTINCT page_id FROM page_blocks WHERE reusable_block_id = ?', [(int) $block['reusable_block_id']]), 'page_id'))
            : [$pageId];
        foreach ($historyPages as $historyPageId) $this->beginDraftChange($historyPageId);
        $now = Clock::nowUtc();
        if (!empty($block['reusable_block_id'])) {
            $reusableId = (int) $block['reusable_block_id'];
            db()->transaction(function (Database $db) use ($json, $now, $reusableId) {
                $db->update('reusable_content_blocks', ['content_json' => $json, 'updated_at' => $now], 'id = ?', [$reusableId]);
                $db->run('UPDATE page_blocks SET content_json = ?, updated_at = ? WHERE reusable_block_id = ?', [$json, $now, $reusableId]);
                $db->run('UPDATE pages SET updated_at = ? WHERE id IN (SELECT page_id FROM page_blocks WHERE reusable_block_id = ?)', [$now, $reusableId]);
            });
        } else {
            db()->update('page_blocks', ['content_json' => $json, 'updated_at' => $now], 'id = ?', [$blockId]);
            $this->touch($pageId);
        }
        foreach ($historyPages as $historyPageId) $this->finishDraftChange($historyPageId);
        return [];
    }

    public function reorderBlocks(int $pageId, array $orderedIds): void
    {
        $current = array_map('intval', array_column(db()->all('SELECT id FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$pageId]), 'id'));
        $ordered = array_map(static fn ($id) => filter_var($id, FILTER_VALIDATE_INT) ?: 0, $orderedIds);
        $a = $current;
        $b = $ordered;
        sort($a);
        sort($b);
        if (!$current || count($ordered) !== count($current) || count(array_unique($ordered)) !== count($ordered) || $a !== $b || in_array(0, $ordered, true)) {
            throw new RuntimeException('The block order is invalid. Refresh the editor and try again.');
        }
        $this->beginDraftChange($pageId);
        db()->transaction(function (Database $db) use ($pageId, $ordered) {
            foreach ($ordered as $position => $blockId) {
                $db->run('UPDATE page_blocks SET position = ?, updated_at = ? WHERE id = ? AND page_id = ?', [$position, Clock::nowUtc(), $blockId, $pageId]);
            }
        });
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
    }

    public function duplicateBlock(int $pageId, int $blockId): int
    {
        $block = db()->one('SELECT pb.*, COALESCE(r.content_json, pb.content_json) AS effective_content_json FROM page_blocks pb LEFT JOIN reusable_content_blocks r ON r.id = pb.reusable_block_id WHERE pb.id = ? AND pb.page_id = ?', [$blockId, $pageId]);
        if (!$block) {
            throw new RuntimeException('Block not found.');
        }
        $this->beginDraftChange($pageId);
        $position = (int) db()->value('SELECT COALESCE(MAX(position), -1) + 1 FROM page_blocks WHERE page_id = ?', [$pageId]);
        $now = Clock::nowUtc();
        $newId = db()->insert('page_blocks', [
            'page_id' => $pageId,
            'block_type' => $block['block_type'],
            'content_json' => $block['effective_content_json'],
            'position' => $position,
            'reusable_block_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
        return $newId;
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
        $this->beginDraftChange($pageId);
        db()->transaction(function (Database $db) use ($ids, $pageId) {
            foreach ($ids as $pos => $id) {
                $db->run('UPDATE page_blocks SET position = ? WHERE id = ? AND page_id = ?', [$pos, $id, $pageId]);
            }
        });
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
    }

    public function deleteBlock(int $pageId, int $blockId): void
    {
        $this->beginDraftChange($pageId);
        db()->run('DELETE FROM page_blocks WHERE id = ? AND page_id = ?', [$blockId, $pageId]);
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
    }

    public function publish(int $pageId, ?int $userId): int
    {
        $page = $this->find($pageId);
        if (!$page) throw new RuntimeException('Page not found.');
        $builderRow = db()->one('SELECT document_json FROM page_builder_documents WHERE page_id = ?', [$pageId]);
        $document = $builderRow ? json_decode($builderRow['document_json'], true) : null;
        $blocks = [];
        if (is_array($document)) {
            $errors = \App\Services\Builder\DocumentSchema::validate($document);
            if ($errors || empty($document['nodes'])) throw new RuntimeException($errors ? implode(' ', $errors) : 'Add at least one section before publishing.');
        } else {
            $blocks = $this->draftForRender($pageId);
            if (!$blocks) throw new RuntimeException('Add at least one block before publishing.');
        }
        return (int) db()->transaction(function (Database $db) use ($page, $blocks, $document, $userId) {
            $number = (int) $db->value('SELECT COALESCE(MAX(revision_number), 0) + 1 FROM page_revisions WHERE page_id = ?', [$page['id']]);
            $now = Clock::nowUtc();
            $snapshot = ['title' => $page['title'], 'seo_title' => $page['seo_title'], 'seo_description' => $page['seo_description'], 'blocks' => $blocks];
            if ($document !== null) $snapshot['document'] = $document;
            $snapshot['published_artifacts'] = PublishedPageService::write((int) $page['id'], $number, $snapshot);
            $revisionId = $db->insert('page_revisions', [
                'page_id' => $page['id'], 'revision_number' => $number,
                'content_snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_published' => 1, 'created_by' => $userId, 'created_at' => $now,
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
        if (!is_array($snapshot)) {
            throw new RuntimeException('The selected page revision is unreadable.');
        }
        $this->beginDraftChange($pageId);
        db()->transaction(function (Database $db) use ($pageId, $snapshot) {
            if (isset($snapshot['document']) && is_array($snapshot['document'])) {
                $document = $snapshot['document'];
                $errors = \\App\\Services\\Builder\\DocumentSchema::validate($document);
                if ($errors) {
                    throw new RuntimeException('The selected visual page revision is invalid: ' . implode(' ', $errors));
                }
                $current = $db->one('SELECT revision FROM page_builder_documents WHERE page_id = ?', [$pageId]);
                $next = $current ? (int) $current['revision'] + 1 : 1;
                $document['schema_version'] = \\App\\Services\\Builder\\DocumentSchema::VERSION;
                $document['page_id'] = $pageId;
                $document['revision'] = $next;
                $json = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                if ($json === false) {
                    throw new RuntimeException('The selected visual page revision could not be encoded.');
                }
                $checksum = hash('sha256', $json);
                $now = Clock::nowUtc();
                if ($current) {
                    $db->update('page_builder_documents', [
                        'schema_version' => \\App\\Services\\Builder\\DocumentSchema::VERSION,
                        'revision' => $next,
                        'document_json' => $json,
                        'checksum' => $checksum,
                        'updated_at' => $now,
                    ], 'page_id = ?', [$pageId]);
                } else {
                    $db->insert('page_builder_documents', [
                        'page_id' => $pageId,
                        'schema_version' => \\App\\Services\\Builder\\DocumentSchema::VERSION,
                        'revision' => $next,
                        'document_json' => $json,
                        'checksum' => $checksum,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $db->insert('page_builder_revisions', [
                    'page_id' => $pageId,
                    'revision_number' => $next,
                    'schema_version' => \\App\\Services\\Builder\\DocumentSchema::VERSION,
                    'document_json' => $json,
                    'checksum' => $checksum,
                    'created_at' => $now,
                ]);
                $db->run(
                    'DELETE FROM page_builder_revisions WHERE page_id = ? AND revision_number NOT IN (SELECT revision_number FROM page_builder_revisions WHERE page_id = ? ORDER BY revision_number DESC LIMIT 50)',
                    [$pageId, $pageId]
                );
                return;
            }
            $db->run('DELETE FROM page_builder_documents WHERE page_id = ?', [$pageId]);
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
                    'reusable_block_id' => !empty($block['reusable_id']) && $db->value('SELECT 1 FROM reusable_content_blocks WHERE id = ?', [(int) $block['reusable_id']]) ? (int) $block['reusable_id'] : null,
                    'position' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
        $this->touch($pageId);
        $this->finishDraftChange($pageId);
    }

    public function delete(int $pageId): void
    {
        $page = $this->find($pageId);
        if ($page && $page['page_type'] === 'home') {
            throw new RuntimeException('The homepage cannot be deleted.');
        }
        db()->run('DELETE FROM pages WHERE id = ?', [$pageId]);
    }


    public function draftHistoryState(int $pageId): array
    {
        $position = (int) (db()->value('SELECT draft_history_position FROM pages WHERE id = ?', [$pageId]) ?? 0);
        return [
            'can_undo' => $position > 0 && (bool) db()->value('SELECT 1 FROM page_draft_history WHERE page_id = ? AND position = ?', [$pageId, $position - 1]),
            'can_redo' => (bool) db()->value('SELECT 1 FROM page_draft_history WHERE page_id = ? AND position = ?', [$pageId, $position + 1]),
        ];
    }

    public function undoDraft(int $pageId): bool
    {
        $position = (int) (db()->value('SELECT draft_history_position FROM pages WHERE id = ?', [$pageId]) ?? 0);
        if ($position < 1) return false;
        $row = db()->one('SELECT snapshot_json FROM page_draft_history WHERE page_id = ? AND position = ?', [$pageId, $position - 1]);
        if (!$row) return false;
        $this->applyDraftSnapshot($pageId, json_decode($row['snapshot_json'], true) ?: []);
        db()->update('pages', ['draft_history_position' => $position - 1, 'updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
        return true;
    }

    public function redoDraft(int $pageId): bool
    {
        $position = (int) (db()->value('SELECT draft_history_position FROM pages WHERE id = ?', [$pageId]) ?? 0);
        $row = db()->one('SELECT snapshot_json FROM page_draft_history WHERE page_id = ? AND position = ?', [$pageId, $position + 1]);
        if (!$row) return false;
        $this->applyDraftSnapshot($pageId, json_decode($row['snapshot_json'], true) ?: []);
        db()->update('pages', ['draft_history_position' => $position + 1, 'updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
        return true;
    }

    private function beginDraftChange(int $pageId): void
    {
        if (db()->value('SELECT 1 FROM page_draft_history WHERE page_id = ? LIMIT 1', [$pageId])) return;
        $snapshot = $this->draftSnapshot($pageId);
        db()->insert('page_draft_history', [
            'page_id' => $pageId,
            'position' => 0,
            'snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => Clock::nowUtc(),
        ]);
        db()->update('pages', ['draft_history_position' => 0], 'id = ?', [$pageId]);
    }

    private function finishDraftChange(int $pageId): void
    {
        $position = (int) (db()->value('SELECT draft_history_position FROM pages WHERE id = ?', [$pageId]) ?? 0);
        $snapshot = json_encode($this->draftSnapshot($pageId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $current = db()->value('SELECT snapshot_json FROM page_draft_history WHERE page_id = ? AND position = ?', [$pageId, $position]);
        if ($current === $snapshot) return;
        db()->run('DELETE FROM page_draft_history WHERE page_id = ? AND position > ?', [$pageId, $position]);
        $next = $position + 1;
        db()->insert('page_draft_history', [
            'page_id' => $pageId,
            'position' => $next,
            'snapshot_json' => $snapshot,
            'created_at' => Clock::nowUtc(),
        ]);
        db()->update('pages', ['draft_history_position' => $next, 'updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
        db()->run('DELETE FROM page_draft_history WHERE page_id = ? AND position < ?', [$pageId, max(0, $next - 49)]);
    }

    private function draftSnapshot(int $pageId): array
    {
        $page = $this->find($pageId);
        return [
            'title' => $page['title'] ?? '',
            'seo_title' => $page['seo_title'] ?? null,
            'seo_description' => $page['seo_description'] ?? null,
            'blocks' => $this->draftForRender($pageId),
        ];
    }

    private function applyDraftSnapshot(int $pageId, array $snapshot): void
    {
        db()->transaction(function (Database $db) use ($pageId, $snapshot) {
            $db->run('DELETE FROM page_blocks WHERE page_id = ?', [$pageId]);
            $db->update('pages', [
                'title' => (string) ($snapshot['title'] ?? ''),
                'seo_title' => $snapshot['seo_title'] ?? null,
                'seo_description' => $snapshot['seo_description'] ?? null,
                'updated_at' => Clock::nowUtc(),
            ], 'id = ?', [$pageId]);
            foreach (($snapshot['blocks'] ?? []) as $index => $block) {
                $type = (string) ($block['type'] ?? '');
                if (!BlockRegistry::exists($type)) continue;
                $reusableId = (int) ($block['reusable_id'] ?? 0);
                if ($reusableId < 1 || !$db->value('SELECT 1 FROM reusable_content_blocks WHERE id = ?', [$reusableId])) $reusableId = null;
                $now = Clock::nowUtc();
                $db->insert('page_blocks', [
                    'page_id' => $pageId,
                    'block_type' => $type,
                    'content_json' => json_encode($block['content'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'reusable_block_id' => $reusableId,
                    'position' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    private function touch(int $pageId): void
    {
        db()->update('pages', ['updated_at' => Clock::nowUtc()], 'id = ?', [$pageId]);
    }
}
