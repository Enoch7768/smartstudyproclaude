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
                $tabletWidth = in_array($content['tablet_section_width'] ?? 'inherit', ['inherit', 'narrow', 'standard', 'wide', 'full'], true) ? (string) ($content['tablet_section_width'] ?? 'inherit') : 'inherit';
                $tabletSpacing = in_array($content['tablet_section_spacing'] ?? 'inherit', ['inherit', 'compact', 'standard', 'spacious'], true) ? (string) ($content['tablet_section_spacing'] ?? 'inherit') : 'inherit';
                $tabletAlignment = in_array($content['tablet_section_alignment'] ?? 'inherit', ['inherit', 'left', 'center', 'right'], true) ? (string) ($content['tablet_section_alignment'] ?? 'inherit') : 'inherit';
                $tabletVisibility = ($content['tablet_section_visibility'] ?? 'show') === 'hide' ? 'hide' : 'show';
                $mobileWidth = in_array($content['mobile_section_width'] ?? 'inherit', ['inherit', 'narrow', 'standard', 'wide', 'full'], true) ? (string) ($content['mobile_section_width'] ?? 'inherit') : 'inherit';
                $mobileSpacing = in_array($content['mobile_section_spacing'] ?? 'inherit', ['inherit', 'compact', 'standard', 'spacious'], true) ? (string) ($content['mobile_section_spacing'] ?? 'inherit') : 'inherit';
                $mobileAlignment = in_array($content['mobile_section_alignment'] ?? 'inherit', ['inherit', 'left', 'center', 'right'], true) ? (string) ($content['mobile_section_alignment'] ?? 'inherit') : 'inherit';
                $mobileVisibility = ($content['mobile_section_visibility'] ?? 'show') === 'hide' ? 'hide' : 'show';
                $classes = 'ssp-cms-block-layout ssp-cms-layout-bg-' . $background . ' ssp-cms-layout-spacing-' . $spacing . ' ssp-cms-layout-width-' . $width . ' ssp-cms-layout-align-' . $alignment
                    . ' ssp-cms-layout-tablet-width-' . $tabletWidth . ' ssp-cms-layout-tablet-spacing-' . $tabletSpacing . ' ssp-cms-layout-tablet-align-' . $tabletAlignment . ' ssp-cms-layout-tablet-visibility-' . $tabletVisibility
                    . ' ssp-cms-layout-mobile-width-' . $mobileWidth . ' ssp-cms-layout-mobile-spacing-' . $mobileSpacing . ' ssp-cms-layout-mobile-align-' . $mobileAlignment . ' ssp-cms-layout-mobile-visibility-' . $mobileVisibility;
                if ($editable && (int) ($block['id'] ?? 0) > 0) {
                    $classes .= ' ssp-cms-preview-block';
                    $html .= '<div class="' . $classes . '" data-cms-block-id="' . (int) $block['id'] . '" data-cms-block-type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $blockHtml . '</div>';
                } elseif ($background !== 'default' || $spacing !== 'standard' || $width !== 'standard' || $alignment !== 'left'
                    || $tabletWidth !== 'inherit' || $tabletSpacing !== 'inherit' || $tabletAlignment !== 'inherit' || $tabletVisibility !== 'show'
                    || $mobileWidth !== 'inherit' || $mobileSpacing !== 'inherit' || $mobileAlignment !== 'inherit' || $mobileVisibility !== 'show') {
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
