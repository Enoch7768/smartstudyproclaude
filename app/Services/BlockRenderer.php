<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use Throwable;

final class BlockRenderer
{
    public static function render(array $blocks, bool $editable = false): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? '');
            if (!BlockRegistry::exists($type)) {
                continue;
            }
            $content = $block['content'] ?? [];
            try {
                $blockHtml = View::partial('components/blocks/' . $type, ['c' => $content, 'media' => new MediaService()]);
                $background = in_array($content['section_background'] ?? 'default', ['default', 'soft', 'surface'], true) ? (string) ($content['section_background'] ?? 'default') : 'default';
                $spacing = in_array($content['section_spacing'] ?? 'standard', ['compact', 'standard', 'spacious'], true) ? (string) ($content['section_spacing'] ?? 'standard') : 'standard';
                $width = in_array($content['section_width'] ?? 'standard', ['narrow', 'standard', 'wide', 'full'], true) ? (string) ($content['section_width'] ?? 'standard') : 'standard';
                $alignment = in_array($content['section_alignment'] ?? 'left', ['left', 'center', 'right'], true) ? (string) ($content['section_alignment'] ?? 'left') : 'left';
                $classes = 'ssp-cms-block-layout ssp-cms-layout-bg-' . $background . ' ssp-cms-layout-spacing-' . $spacing . ' ssp-cms-layout-width-' . $width . ' ssp-cms-layout-align-' . $alignment;
                if ($editable && (int) ($block['id'] ?? 0) > 0) {
                    $classes .= ' ssp-cms-preview-block';
                    $html .= '<div class="' . $classes . '" data-cms-block-id="' . (int) $block['id'] . '" data-cms-block-type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $blockHtml . '</div>';
                } elseif ($background !== 'default' || $spacing !== 'standard' || $width !== 'standard' || $alignment !== 'left') {
                    $html .= '<div class="' . $classes . '">' . $blockHtml . '</div>';
                } else {
                    $html .= $blockHtml;
                }
            } catch (Throwable $e) {
                \App\Core\Logger::warning('cms.block', 'Block failed to render', ['type' => $type, 'error' => $e->getMessage()]);
            }
        }
        return $html;
    }
}
