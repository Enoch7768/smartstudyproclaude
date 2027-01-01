<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\MediaService;
use RuntimeException;

final class MediaController extends Controller
{
    public function show(Request $r, string $publicId): Response
    {
        $svc = new MediaService();
        $media = $svc->findByPublicId($publicId);
        if (!$media || $media['visibility'] !== 'public' || $media['media_category'] !== 'images') {
            $this->notFound();
        }
        // A public media record must never expose an asset that is also attached
        // to protected learning content or a digital product file.
        $protectedUse = db()->value(
            'SELECT 1 FROM lessons WHERE media_id = ? UNION ALL SELECT 1 FROM product_files WHERE media_file_id = ? LIMIT 1',
            [(int) $media['id'], (int) $media['id']]
        );
        if (db()->value("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'support_attachments'")) {
            $protectedUse = $protectedUse || db()->value(
                'SELECT 1 FROM support_attachments WHERE media_file_id = ? LIMIT 1',
                [(int) $media['id']]
            );
        }
        if ($protectedUse) {
            $this->notFound();
        }
        try {
            $path = $svc->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        $response = Response::file($path, $media['original_name'], $media['mime_type'], true, $r);
        $response->headers['Cache-Control'] = 'public, max-age=86400';
        $response->headers['Cross-Origin-Resource-Policy'] = 'same-origin';
        $response->headers['X-Robots-Tag'] = 'noindex, nofollow';
        return $response;
    }
}
