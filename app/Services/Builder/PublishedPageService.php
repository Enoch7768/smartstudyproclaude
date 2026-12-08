<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Services\BlockRenderer;
use RuntimeException;

final class PublishedPageService
{
    public static function write(int $pageId, int $revision, array $snapshot): array
    {
        if ($pageId < 1 || $revision < 1) {
            throw new RuntimeException('Published page artifact identity is invalid.');
        }
        if (isset($snapshot['document']) && is_array($snapshot['document'])) {
            $rendered = DocumentRenderer::renderArtifacts($snapshot['document']);
            $html = $rendered['html'];
            $css = $rendered['css'];
        } else {
            $html = BlockRenderer::render((array) ($snapshot['blocks'] ?? []), false);
            $css = '';
        }
        $htmlPath = rtrim((string) config('storage.path'), '/\\') . '/published-pages/' . $pageId . '/r' . $revision . '.html';
        $cssPath = BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r' . $revision . '.css';
        self::atomicWrite($htmlPath, $html);
        self::atomicWrite($cssPath, $css);
        return [
            'revision' => $revision,
            'html_sha256' => hash('sha256', $html),
            'css_sha256' => hash('sha256', $css),
        ];
    }

    public static function read(int $pageId, array $snapshot): ?array
    {
        if (self::hasLiveBindings($snapshot)) {
            return null;
        }
        $artifacts = $snapshot['published_artifacts'] ?? null;
        $revision = (int) ($artifacts['revision'] ?? 0);
        if ($pageId < 1 || $revision < 1 || empty($artifacts['html_sha256']) || empty($artifacts['css_sha256'])) {
            return null;
        }
        $htmlPath = rtrim((string) config('storage.path'), '/\\') . '/published-pages/' . $pageId . '/r' . $revision . '.html';
        $cssPath = BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r' . $revision . '.css';
        if (!is_file($htmlPath) || !is_file($cssPath)) {
            return null;
        }
        $htmlHash = hash_file('sha256', $htmlPath);
        $cssHash = hash_file('sha256', $cssPath);
        if (!is_string($htmlHash) || !is_string($cssHash)
            || !hash_equals((string) $artifacts['html_sha256'], $htmlHash)
            || !hash_equals((string) $artifacts['css_sha256'], $cssHash)) {
            return null;
        }
        return [
            'html' => (string) file_get_contents($htmlPath),
            'stylesheet' => '/assets/published-pages/page-' . $pageId . '-r' . $revision . '.css?v=' . substr($cssHash, 0, 16),
        ];
    }

    private static function hasLiveBindings(array $snapshot): bool
    {
        foreach ((array) ($snapshot['blocks'] ?? []) as $block) {
            if (!empty($block['reusable_id']) || in_array((string) ($block['type'] ?? ''), ['products', 'courses', 'contact'], true)) {
                return true;
            }
        }
        $scan = function (array $nodes) use (&$scan): bool {
            foreach ($nodes as $node) {
                if (!is_array($node)) continue;
                $type = (string) ($node['type'] ?? '');
                $props = (array) ($node['props'] ?? []);
                if (in_array($type, ['product-grid', 'repeater', 'nav', 'form', 'site-actions', 'site-footer-info', 'site-copyright'], true)
                    || ($type === 'legacy-block' && (!empty($props['reusableId']) || in_array((string) ($props['blockType'] ?? ''), ['products', 'courses', 'contact'], true)))) {
                    return true;
                }
                if ($scan((array) ($node['children'] ?? []))) return true;
            }
            return false;
        };
        return $scan((array) ($snapshot['document']['nodes'] ?? []));
    }

    private static function atomicWrite(string $path, string $contents): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('The published page directory could not be created.');
        }
        $temporary = tempnam($directory, '.publish-');
        if ($temporary === false) {
            throw new RuntimeException('A temporary published page file could not be created.');
        }
        try {
            $written = file_put_contents($temporary, $contents, LOCK_EX);
            if ($written === false || $written !== strlen($contents)) {
                throw new RuntimeException('A published page artifact could not be written completely.');
            }
            @chmod($temporary, 0640);
            if (!rename($temporary, $path)) {
                throw new RuntimeException('A published page artifact could not be activated.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
