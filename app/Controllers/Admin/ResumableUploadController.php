<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\ResumableUploadService;
use RuntimeException;

final class ResumableUploadController extends Controller
{
    public function initialize(Request $request): Response
    {
        try {
            $service = new ResumableUploadService();
            return Response::json(['ok' => true] + $service->initialize(
                (int) auth()->id(),
                (string) $request->post('filename', ''),
                (int) $request->post('size', 0),
                $request->post('visibility') === 'private' ? 'private' : 'public',
                (string) $request->post('target', 'media'),
                (string) $request->post('category', '')
            ), 201);
        } catch (RuntimeException $e) {
            $this->logUploadError('initialize', $e);
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->httpStatus($e));
        }
    }

    public function chunk(Request $request): Response
    {
        try {
            $file = $request->file('chunk');
            if (!$file) throw new RuntimeException('Choose an upload chunk.', 422);
            $result = (new ResumableUploadService())->acceptChunk(
                (string) $request->post('upload_id', ''),
                (int) auth()->id(),
                (int) $request->post('index', -1),
                $file,
                (string) $request->post('sha256', '')
            );
            return Response::json(['ok' => true] + $result);
        } catch (RuntimeException $e) {
            $this->logUploadError('chunk', $e, (string) $request->post('upload_id', ''));
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->httpStatus($e));
        }
    }

    public function status(Request $request, string $id): Response
    {
        try {
            return Response::json(['ok' => true] + (new ResumableUploadService())->status($id, (int) auth()->id()));
        } catch (RuntimeException $e) {
            $this->logUploadError('status', $e, $id);
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->httpStatus($e));
        }
    }

    public function complete(Request $request, string $id): Response
    {
        try {
            $target = (string) db()->value('SELECT target FROM resumable_uploads WHERE id = ? AND user_id = ?', [$id, (int) auth()->id()]);
            if (!in_array($target, ['media', 'builder'], true)) throw new RuntimeException('Upload session not found or expired.', 404);
            $alreadyComplete = db()->value('SELECT status FROM resumable_uploads WHERE id = ? AND user_id = ?', [$id, (int) auth()->id()]) === 'complete';
            $media = (new ResumableUploadService())->complete($id, (int) auth()->id());
            if (!$alreadyComplete) AuditService::admin($target === 'builder' ? 'builder.media.upload' : 'media.upload', 'media', (int) $media['id'], null, ['name' => $media['original_name'], 'visibility' => $media['visibility'], 'resumable' => true]);
            $item = [
                'id' => (int) $media['id'],
                'name' => $media['original_name'],
                'alt' => $media['alt_text'] ?? '',
                'publicId' => $media['public_id'],
                'url' => $media['visibility'] === 'public' ? '/media/' . $media['public_id'] : null,
                'category' => $media['media_category'],
            ];
            return Response::json(['ok' => true, 'item' => $item], 201);
        } catch (RuntimeException $e) {
            $this->logUploadError('complete', $e, $id);
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->httpStatus($e));
        }
    }

    public function cancel(Request $request, string $id): Response
    {
        try {
            (new ResumableUploadService())->cancel($id, (int) auth()->id());
            return Response::json(['ok' => true]);
        } catch (RuntimeException $e) {
            $this->logUploadError('cancel', $e, $id);
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->httpStatus($e));
        }
    }

    private function logUploadError(string $stage, RuntimeException $error, string $uploadId = ''): void
    {
        error_log('[SmartStudyPro upload] ' . json_encode([
            'stage' => $stage,
            'upload_id' => preg_match('/^[a-f0-9]{64}$/D', $uploadId) ? $uploadId : null,
            'user_id' => (int) auth()->id(),
            'http_status' => $this->httpStatus($error),
            'error_code' => $error->getCode(),
            'message' => $error->getMessage(),
            'at' => gmdate('c'),
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function httpStatus(RuntimeException $error): int
    {
        return in_array($error->getCode(), [403, 404, 409, 410, 413, 422], true) ? $error->getCode() : 500;
    }
}
