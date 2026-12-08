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
        if (!$media || $media['visibility'] !== 'public' || !in_array($media['media_category'], ['images', 'videos'], true)) {
            $this->notFound();
        }
        try {
            $path = $svc->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        $response = Response::file($path, $media['original_name'], $media['mime_type'], true, $r);
        $response->headers['Cache-Control'] = 'public, max-age=86400';
        return $response;
    }
}
