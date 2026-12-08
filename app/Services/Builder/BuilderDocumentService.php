<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Services\PageService;
use App\Support\Clock;
use RuntimeException;

final class BuilderDocumentService
{
    public function get(int $pageId): array
    {
        $page = (new PageService())->find($pageId);
        if (!$page) {
            throw new RuntimeException('Page not found.', 404);
        }
        $row = db()->one('SELECT revision, schema_version, document_json, checksum, updated_at FROM page_builder_documents WHERE page_id = ?', [$pageId]);
        if (!$row) {
            $legacyBlocks = (int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]);
            return [
                'page' => ['id' => $pageId, 'title' => $page['title'], 'slug' => $page['slug'], 'status' => $page['status']],
                'document' => null,
                'revision' => 0,
                'requires_legacy_import' => $legacyBlocks > 0,
                'can_initialize' => $legacyBlocks === 0,
            ];
        }
        $document = json_decode($row['document_json'], true);
        if (!is_array($document)) {
            throw new RuntimeException('The saved page document is unreadable.', 500);
        }
        return [
            'page' => ['id' => $pageId, 'title' => $page['title'], 'slug' => $page['slug'], 'status' => $page['status']],
            'document' => $document,
            'revision' => (int) $row['revision'],
            'checksum' => $row['checksum'],
            'updated_at' => $row['updated_at'],
            'requires_legacy_import' => false,
            'can_initialize' => false,
        ];
    }

    public function save(int $pageId, int $baseRevision, array $document, ?int $userId, bool $allowLegacyImport = false): array
    {
        $page = (new PageService())->find($pageId);
        if (!$page) {
            throw new RuntimeException('Page not found.', 404);
        }
        if ($baseRevision < 0) {
            throw new RuntimeException('Base revision is invalid.', 422);
        }
        $errors = DocumentSchema::validate($document);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors), 422);
        }

        return db()->transaction(function () use ($pageId, $baseRevision, $document, $userId, $allowLegacyImport): array {
            $current = db()->one('SELECT revision FROM page_builder_documents WHERE page_id = ?', [$pageId]);
            if (!$current) {
                if ($baseRevision !== 0) {
                    throw new RuntimeException('The page document has changed. Reload before saving.', 409);
                }
                $legacyBlocks = (int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]);
                if ($legacyBlocks > 0 && !$allowLegacyImport) {
                    throw new RuntimeException('This page uses the existing CMS format and must be imported before visual editing.', 409);
                }
                $nextRevision = 1;
            } else {
                $currentRevision = (int) $current['revision'];
                if ($currentRevision !== $baseRevision) {
                    throw new RuntimeException('The page document has changed. Reload before saving.', 409);
                }
                $nextRevision = $currentRevision + 1;
            }

            $document['schema_version'] = DocumentSchema::VERSION;
            $document['page_id'] = $pageId;
            $document['revision'] = $nextRevision;
            $json = json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($json === false) {
                throw new RuntimeException('The page document could not be encoded.', 422);
            }
            $checksum = hash('sha256', $json);
            $now = Clock::nowUtc();

            if (!$current) {
                db()->insert('page_builder_documents', [
                    'page_id' => $pageId,
                    'schema_version' => DocumentSchema::VERSION,
                    'revision' => $nextRevision,
                    'document_json' => $json,
                    'checksum' => $checksum,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $changed = db()->execute(
                    'UPDATE page_builder_documents SET schema_version = ?, revision = ?, document_json = ?, checksum = ?, updated_by = ?, updated_at = ? WHERE page_id = ? AND revision = ?',
                    [DocumentSchema::VERSION, $nextRevision, $json, $checksum, $userId, $now, $pageId, $baseRevision]
                );
                if ($changed !== 1) {
                    throw new RuntimeException('The page document changed while saving. Reload before saving.', 409);
                }
            }

            db()->insert('page_builder_revisions', [
                'page_id' => $pageId,
                'revision_number' => $nextRevision,
                'schema_version' => DocumentSchema::VERSION,
                'document_json' => $json,
                'checksum' => $checksum,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            db()->execute(
                'DELETE FROM page_builder_revisions WHERE page_id = ? AND revision_number NOT IN (SELECT revision_number FROM page_builder_revisions WHERE page_id = ? ORDER BY revision_number DESC LIMIT 50)',
                [$pageId, $pageId]
            );
            return ['document' => $document, 'revision' => $nextRevision, 'checksum' => $checksum, 'saved_at' => $now];
        });
    }


    public function previewLegacy(int $pageId): array
    {
        $page = (new PageService())->find($pageId);
        if (!$page) {
            throw new RuntimeException('Page not found.', 404);
        }
        if (db()->value('SELECT 1 FROM page_builder_documents WHERE page_id = ?', [$pageId])) {
            throw new RuntimeException('This page already has a visual document.', 409);
        }
        $blocks = (new PageService())->draftForRender($pageId);
        if (!$blocks) {
            throw new RuntimeException('There are no legacy CMS sections to import.', 422);
        }
        $document = $this->legacyDocument($blocks);
        $errors = DocumentSchema::validate($document);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors), 422);
        }
        $types = \App\Services\BlockRegistry::types();
        $sections = [];
        foreach ($blocks as $index => $block) {
            $type = (string) ($block['type'] ?? '');
            $content = (array) ($block['content'] ?? []);
            $sections[] = [
                'position' => $index + 1,
                'type' => $type,
                'label' => (string) ($types[$type]['label'] ?? $type),
                'title' => trim((string) ($content['heading'] ?? $content['title'] ?? $content['label'] ?? '')),
                'has_reusable_source' => (int) ($block['reusable_id'] ?? 0) > 0,
            ];
        }
        $snapshot = json_encode($blocks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($snapshot === false) {
            throw new RuntimeException('The existing page content could not be checked.', 500);
        }
        return [
            'page' => ['id' => $pageId, 'title' => $page['title'], 'slug' => $page['slug']],
            'section_count' => count($sections),
            'sections' => $sections,
            'source_checksum' => hash('sha256', $snapshot),
            'backup' => ['version' => 1, 'page_id' => $pageId, 'created_at' => Clock::nowUtc(), 'source_checksum' => hash('sha256', $snapshot), 'blocks' => $blocks],
            'valid' => true,
            'preserves_legacy_content' => true,
        ];
    }

    public function importLegacy(int $pageId, ?int $userId, string $expectedChecksum): array
    {
        $page = (new PageService())->find($pageId);
        if (!$page) {
            throw new RuntimeException('Page not found.', 404);
        }
        if (db()->value('SELECT 1 FROM page_builder_documents WHERE page_id = ?', [$pageId])) {
            throw new RuntimeException('This page already has a visual document.', 409);
        }
        $blocks = (new PageService())->draftForRender($pageId);
        if (!$blocks) {
            throw new RuntimeException('There are no legacy CMS sections to import.', 422);
        }
        $snapshot = json_encode($blocks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($snapshot === false) {
            throw new RuntimeException('The existing page content could not be checked.', 500);
        }
        if (!preg_match('/^[a-f0-9]{64}$/D', $expectedChecksum) || !hash_equals(hash('sha256', $snapshot), $expectedChecksum)) {
            throw new RuntimeException('The existing page changed after preview. Review the updated content before importing.', 409);
        }
        return $this->save($pageId, 0, $this->legacyDocument($blocks), $userId, true);
    }

    public function restoreLegacySnapshot(int $pageId, array $blocks, ?int $userId): array
    {
        $current = $this->get($pageId);
        return $this->save($pageId, (int) $current['revision'], $this->legacyDocument($blocks), $userId, (int) $current['revision'] === 0);
    }

    private function legacyDocument(array $blocks): array
    {
        $nodes = [];
        foreach ($blocks as $index => $block) {
            $type = (string) ($block['type'] ?? '');
            $content = (array) ($block['content'] ?? []);
            if (!\App\Services\BlockRegistry::exists($type)) {
                throw new RuntimeException('A legacy section uses an unsupported CMS type. No content was changed.', 422);
            }
            [$content, $errors] = \App\Services\BlockRegistry::sanitize($type, $content);
            if ($errors) {
                throw new RuntimeException('A legacy section contains content that needs review before import. No content was changed.', 422);
            }
            $legacyId = (int) ($block['id'] ?? ($index + 1));
            if ($legacyId < 1) $legacyId = $index + 1;
            $reusableId = (int) ($block['reusable_id'] ?? 0);
            $nodes[] = ['id' => 'legacy_' . $legacyId, 'type' => 'legacy-block', 'props' => ['blockType' => $type, 'content' => $content, 'reusableId' => $reusableId > 0 ? $reusableId : null], 'style' => [], 'children' => []];
        }
        return ['schema_version' => DocumentSchema::VERSION, 'theme' => ['tokens' => []], 'nodes' => $nodes];
    }
    public function restore(int $pageId, int $revisionNumber, ?int $userId): array
    {
        $current = $this->get($pageId);
        $row = db()->one('SELECT document_json FROM page_builder_revisions WHERE page_id = ? AND revision_number = ?', [$pageId, $revisionNumber]);
        if (!$row) {
            throw new RuntimeException('The selected revision is no longer available.', 404);
        }
        $document = json_decode($row['document_json'], true);
        if (!is_array($document)) {
            throw new RuntimeException('The selected revision could not be read.', 500);
        }
        return $this->save($pageId, (int) $current['revision'], $document, $userId);
    }

    public function history(int $pageId): array
    {
        if (!(new PageService())->find($pageId)) {
            throw new RuntimeException('Page not found.', 404);
        }
        return db()->all(
            'SELECT revision_number AS revision, checksum, created_at FROM page_builder_revisions WHERE page_id = ? ORDER BY revision_number DESC LIMIT 50',
            [$pageId]
        );
    }
}
