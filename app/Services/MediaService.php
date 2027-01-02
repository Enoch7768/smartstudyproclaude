<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class MediaService
{
    public function fromUpload(array $file, string $visibility, ?int $userId, ?string $alt = null, ?array $onlyCategories = null): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('The uploaded file could not be verified.');
        }
        return $this->storeFromPath((string) $file['tmp_name'], (string) $file['name'], $visibility, $userId, $alt, $onlyCategories, true);
    }

    public function storeFromPath(string $tmpPath, string $originalName, string $visibility, ?int $userId, ?string $alt = null, ?array $onlyCategories = null, bool $move = false): array
    {
        if (!in_array($visibility, ['public', 'private'], true)) {
            throw new RuntimeException('Invalid file visibility.');
        }
        $size = (int) filesize($tmpPath);
        if ($size <= 0) {
            throw new RuntimeException('The file is empty.');
        }
        if ($size > (int) config('storage.max_upload_bytes')) {
            throw new RuntimeException('The file is larger than the allowed size.');
        }
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = config('storage.allowed', []);
        if ($extension === '' || !isset($allowed[$extension])) {
            throw new RuntimeException('This file type is not allowed.');
        }
        $category = config('storage.categories')[$extension];
        if ($onlyCategories !== null && !in_array($category, $onlyCategories, true)) {
            throw new RuntimeException('This kind of file cannot be used here.');
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            throw new RuntimeException('File type inspection is unavailable.');
        }
        try {
            $mime = (string) finfo_file($finfo, $tmpPath);
        } finally {
            finfo_close($finfo);
        }
        if (!in_array($mime, $allowed[$extension], true)) {
            throw new RuntimeException('The file content does not match its file type.');
        }
        if ($category === 'images' && @getimagesize($tmpPath) === false) {
            throw new RuntimeException('The image could not be read.');
        }
        if (in_array($extension, ['docx', 'xlsx', 'pptx', 'zip'], true) && !$this->looksLikeZip($tmpPath)) {
            throw new RuntimeException('The file content does not match its file type.');
        }
        $stored = Str::token(16) . '.' . $extension;
        $relative = 'uploads/' . $category . '/' . $stored;
        $target = (string) config('storage.path') . '/' . $relative;
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0750, true);
        }
        try {
            // Encrypt directly from PHP's upload temp file or the caller's source.
            // Never create a plaintext staging copy inside persistent media storage.
            $optimised = in_array($extension, ['mp4', 'm4v', 'mov', 'm4a'], true) ? (new Mp4FastStart())->rewrite($tmpPath) : null;
            try {
                (new EncryptedMediaStorage())->encryptFile($optimised ?? $tmpPath, $target);
            } finally {
                if ($optimised !== null) {
                    @unlink($optimised);
                }
            }
            @chmod($target, 0640);
        } catch (\Throwable $e) {
            @unlink($target);
            throw $e;
        }
        $name = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename($originalName)) ?? 'file', 0, 150);
        $id = null;
        try {
            $id = db()->insert('media_files', [
                'public_id' => Str::publicId(),
                'original_name' => $name,
                'stored_name' => $stored,
                'storage_path' => $relative,
                'mime_type' => $mime,
                'extension' => $extension,
                'size_bytes' => $size,
                'media_category' => $category,
                'visibility' => $visibility,
                'alt_text' => $alt,
                'uploaded_by' => $userId,
                'created_at' => Clock::nowUtc(),
            ]);
            return db()->one('SELECT * FROM media_files WHERE id = ?', [$id]) ?? throw new RuntimeException('The saved media item could not be reloaded.');
        } catch (\Throwable $e) {
            @unlink($target);
            if ($id !== null) {
                try {
                    db()->run('DELETE FROM media_files WHERE id = ?', [$id]);
                } catch (\Throwable) {
                }
            }
            throw $e;
        }
    }

    private function looksLikeZip(string $path): bool
    {
        $h = fopen($path, 'rb');
        $sig = $h ? fread($h, 4) : '';
        if ($h) {
            fclose($h);
        }
        return $sig === "PK\x03\x04" || $sig === "PK\x05\x06";
    }

    public function replaceUpload(int $id, array $file, ?int $userId): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('The replacement upload could not be verified.');
        }
        return $this->replaceFromPath($id, (string) $file['tmp_name'], (string) $file['name'], $userId, true);
    }

    public function replaceFromPath(int $id, string $tmpPath, string $originalName, ?int $userId, bool $move = false): array
    {
        $existing = $this->find($id);
        if (!$existing) {
            throw new RuntimeException('The media item no longer exists.');
        }
        $replacement = $this->storeFromPath($tmpPath, $originalName, $existing['visibility'], $userId, $existing['alt_text'], [$existing['media_category']], $move);
        $oldPath = $this->path($existing);
        $newPath = $this->path($replacement);
        try {
            db()->transaction(function ($db) use ($existing, $replacement, $userId): void {
                $db->run('DELETE FROM media_files WHERE id = ?', [$replacement['id']]);
                $db->update('media_files', [
                    'original_name' => $replacement['original_name'],
                    'stored_name' => $replacement['stored_name'],
                    'storage_path' => $replacement['storage_path'],
                    'mime_type' => $replacement['mime_type'],
                    'extension' => $replacement['extension'],
                    'size_bytes' => $replacement['size_bytes'],
                    'uploaded_by' => $userId,
                ], 'id = ?', [$existing['id']]);
            });
        } catch (\Throwable $e) {
            @unlink($newPath);
            db()->run('DELETE FROM media_files WHERE id = ?', [$replacement['id']]);
            throw new RuntimeException('The replacement could not be saved. The original file is unchanged.', 0, $e);
        }
        if ($oldPath !== $newPath && is_file($oldPath)) {
            @unlink($oldPath);
        }
        return $this->find($id) ?? throw new RuntimeException('The replacement was saved but could not be reloaded.');
    }

    public function updateAltText(int $id, string $altText): void
    {
        db()->update('media_files', ['alt_text' => trim($altText) === '' ? null : trim($altText)], 'id = ?', [$id]);
    }

    public function find(int $id): ?array
    {
        return db()->one('SELECT * FROM media_files WHERE id = ?', [$id]);
    }

    public function findByPublicId(string $publicId): ?array
    {
        return db()->one('SELECT * FROM media_files WHERE public_id = ?', [$publicId]);
    }

    public function path(array $media): string
    {
        $base = realpath((string) config('storage.path'));
        $full = realpath($base . '/' . $media['storage_path']);
        if ($base === false || $full === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('File is not available.');
        }
        return $full;
    }

    public function url(?array $media): ?string
    {
        return $media && $media['visibility'] === 'public' ? '/media/' . $media['public_id'] : null;
    }

    public function delete(int $id): void
    {
        $media = $this->find($id);
        if (!$media) {
            return;
        }
        try {
            $path = $this->path($media);
            @unlink($path);
        } catch (RuntimeException) {
        }
        db()->run('DELETE FROM media_files WHERE id = ?', [$id]);
    }

    public static function allowsFetch(Request $r, array $media): bool
    {
        $site = $r->header('Sec-Fetch-Site');
        if ($site !== null && $site !== 'same-origin') {
            return false;
        }
        $destination = $r->header('Sec-Fetch-Dest');
        if ($destination === null) {
            return true;
        }
        return in_array($destination, match ($media['media_category']) {
            'videos', 'audio' => ['video', 'audio'],
            'images' => ['image'],
            default => ['empty'],
        }, true);
    }

    public function usage(int $id): array
    {
        $found = [];
        $queries = [
            'Course cover' => 'SELECT title FROM courses WHERE cover_media_id = ?',
            'Product cover' => 'SELECT name FROM products WHERE cover_media_id = ?',
            'Lesson' => 'SELECT title FROM lessons WHERE media_id = ?',
            'Product file' => 'SELECT p.name FROM product_files f JOIN products p ON p.id = f.product_id WHERE f.media_file_id = ?',
        ];
        foreach ($queries as $label => $sql) {
            foreach (db()->all($sql, [$id]) as $row) {
                $found[] = $label . ': ' . reset($row);
            }
        }
        if (!$found && $this->inUse($id)) {
            $found[] = 'Used by a page or support request';
        }
        return $found;
    }

    public function rename(int $id, string $name): void
    {
        $media = $this->find($id) ?? throw new RuntimeException('The media item no longer exists.');
        $base = trim(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename($name)) ?? '');
        $base = trim(preg_replace('/\.' . preg_quote($media['extension'], '/') . '$/i', '', $base) ?? '');
        if ($base === '') {
            throw new RuntimeException('Enter a file name.');
        }
        db()->update('media_files', ['original_name' => mb_substr($base, 0, 140) . '.' . $media['extension']], 'id = ?', [$id]);
    }

    public function inUse(int $id): bool
    {
        $checks = [
            'SELECT 1 FROM courses WHERE cover_media_id = ?',
            'SELECT 1 FROM products WHERE cover_media_id = ?',
            'SELECT 1 FROM lessons WHERE media_id = ?',
            'SELECT 1 FROM product_files WHERE media_file_id = ?',
        ];
        if (db()->value("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'support_attachments'")) {
            $checks[] = 'SELECT 1 FROM support_attachments WHERE media_file_id = ?';
        }
        foreach ($checks as $sql) {
            if (db()->value($sql, [$id])) {
                return true;
            }
        }
        $pid = (string) (db()->value('SELECT public_id FROM media_files WHERE id = ?', [$id]) ?? '');
        if ($pid === '') return false;
        $needle = '%' . $pid . '%';
        foreach (['page_blocks' => 'content_json', 'page_builder_documents' => 'document_json', 'page_builder_revisions' => 'document_json', 'page_builder_components' => 'component_json', 'page_revisions' => 'content_snapshot_json', 'reusable_content_blocks' => 'content_json'] as $table => $column) {
            if (db()->value('SELECT 1 FROM ' . $table . ' WHERE ' . $column . ' LIKE ?', [$needle])) return true;
        }
        return false;
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server allows.',
            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
            default => 'The upload failed. Please try again.',
        };
    }
}
