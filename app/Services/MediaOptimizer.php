<?php

declare(strict_types=1);

namespace App\\Services;

use RuntimeException;

/** Browser-native codecs perform media encoding before upload. */
final class MediaOptimizer
{
    public function optimize(string $source, string $extension, string $category): array
    {
        $extension = strtolower($extension);
        if ($category === 'images' && $extension !== 'webp') {
            throw new RuntimeException('Images must be converted to WebP in the browser before upload.');
        }
        if ($category === 'videos' && !in_array($extension, ['mp4', 'webm'], true)) {
            throw new RuntimeException('Videos must be re-encoded in the browser before upload.');
        }
        return [
            'path' => $source,
            'extension' => $extension,
            'mime' => match ($extension) { 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'webm' => 'video/webm', default => 'application/octet-stream' },
            'size' => (int) filesize($source),
            'temporary' => false,
        ];
    }
}
