<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use Throwable;

final class BlockRenderer
{
    public static function render(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? '');
            if (!BlockRegistry::exists($type)) {
                continue;
            }
            $content = $block['content'] ?? [];
            try {
                $html .= View::partial('components/blocks/' . $type, ['c' => $content, 'media' => new MediaService()]);
            } catch (Throwable $e) {
                \App\Core\Logger::warning('cms.block', 'Block failed to render', ['type' => $type, 'error' => $e->getMessage()]);
            }
        }
        return $html;
    }
}
