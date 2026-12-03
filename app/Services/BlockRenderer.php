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
                if ($editable && (int) ($block['id'] ?? 0) > 0) {
                    $html .= '<div class="ssp-cms-preview-block" data-cms-block-id="' . (int) $block['id'] . '" data-cms-block-type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $blockHtml . '</div>';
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
