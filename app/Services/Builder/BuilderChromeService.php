<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Services\PageService;

final class BuilderChromeService
{
    public static function render(string $part): ?string
    {
        if (!in_array($part, ['header', 'footer'], true)) return null;
        $page = db()->one("SELECT * FROM pages WHERE slug = ? AND is_system = 1 AND status = 'published' AND published_revision_id IS NOT NULL", ['__site_' . $part]);
        if (!$page) return null;
        $snapshot = (new PageService())->publishedContent($page);
        $document = $snapshot['document'] ?? null;
        return is_array($document) ? DocumentRenderer::render($document) : null;
    }
}
