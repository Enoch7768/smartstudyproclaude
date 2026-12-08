<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

final class SupportAttachmentService
{
    private const MAX_FILES = 5;
    private const MAX_FILE_BYTES = 10485760;
    private const MAX_TOTAL_BYTES = 26214400;
    private const ALLOWED_EXTENSIONS = ['pdf', 'txt', 'docx', 'xlsx', 'pptx', 'jpg', 'jpeg', 'png', 'webp'];

    public function store(array $files, int $userId): array
    {
        if (count($files) > self::MAX_FILES) {
            throw new RuntimeException('Attach up to five files to one request.');
        }
        $mediaIds = [];
        $total = 0;
        try {
            foreach ($files as $file) {
                $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
                if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                    throw new RuntimeException('Attach a PDF, Office document, text file or supported image. ZIP archives are not accepted.');
                }
                $tmp = (string) ($file['tmp_name'] ?? '');
                $size = is_file($tmp) ? (int) filesize($tmp) : (int) ($file['size'] ?? 0);
                if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
                    throw new RuntimeException('Each attachment must be smaller than 10 MB.');
                }
                $total += $size;
                if ($total > self::MAX_TOTAL_BYTES) {
                    throw new RuntimeException('The combined attachment size must be 25 MB or less.');
                }
                $media = (new MediaService())->fromUpload($file, 'private', $userId, null, ['documents', 'images']);
                $mediaIds[] = (int) $media['id'];
            }
            return $mediaIds;
        } catch (Throwable $e) {
            $this->discard($mediaIds);
            throw $e;
        }
    }

    public function discard(array $mediaIds): void
    {
        foreach (array_unique(array_map('intval', $mediaIds)) as $id) {
            (new MediaService())->delete($id);
        }
    }
}
