<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\PageService;

$pages = new PageService();
$rows = db()->all("SELECT id, slug, title, status, published_revision_id FROM pages WHERE slug IN ('home', 'about', 'learning-formats') ORDER BY slug");
$report = [];

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $published = $pages->publishedContent($row);
    $publishedBlocks = $published['blocks'] ?? [];
    $draftBlocks = $pages->draftForRender($id);
    $summarize = static function (array $blocks): array {
        return array_map(static function (array $block): array {
            $content = $block['content'] ?? [];
            return [
                'type' => (string) ($block['type'] ?? $block['block_type'] ?? ''),
                'heading' => is_array($content) ? (string) ($content['heading'] ?? '') : '',
                'reusable' => !empty($block['reusable_id']),
            ];
        }, $blocks);
    };

    $publishedSummary = $summarize($publishedBlocks);
    $draftSummary = $summarize($draftBlocks);
    $report[] = [
        'slug' => $row['slug'],
        'title' => $row['title'],
        'status' => $row['status'],
        'published_revision_id' => $row['published_revision_id'] === null ? null : (int) $row['published_revision_id'],
        'published_blocks' => $publishedSummary,
        'draft_blocks' => $draftSummary,
        'draft_matches_published' => $publishedSummary === $draftSummary,
    ];
}

echo json_encode([
    'diagnostic' => 'read-only',
    'pages' => $report,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
