<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Str;
use RuntimeException;

final class ResumableUploadService
{
    public const CHUNK_BYTES = 20971520;
    private string $directory;

    public function __construct()
    {
        $this->directory = rtrim((string) config('storage.path'), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.resumable';
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Resumable upload storage is unavailable.');
        }
        @chmod($this->directory, 0700);
        db()->run('CREATE TABLE IF NOT EXISTS resumable_uploads (
            id TEXT PRIMARY KEY,
            user_id INTEGER NOT NULL,
            target TEXT NOT NULL,
            filename TEXT NOT NULL,
            total_size INTEGER NOT NULL,
            chunk_size INTEGER NOT NULL,
            total_chunks INTEGER NOT NULL,
            received_chunks INTEGER NOT NULL DEFAULT 0,
            chunk_hashes TEXT NOT NULL,
            visibility TEXT NOT NULL,
            category TEXT NOT NULL,
            created_at INTEGER NOT NULL,
            expires_at INTEGER NOT NULL,
            status TEXT NOT NULL,
            media_id INTEGER NULL
        )');
        $this->cleanupExpired();
    }

    public function initialize(int $userId, string $filename, int $size, string $visibility, string $target, string $category): array
    {
        if ($userId < 1) throw new RuntimeException('Sign in to upload files.', 403);
        $filename = basename(str_replace("\\", '/', trim($filename)));
        if ($filename === '' || mb_strlen($filename) > 150 || preg_match('/[\x00-\x1F\x7F]/', $filename)) {
            throw new RuntimeException('The filename is invalid.', 422);
        }
        $max = (int) config('storage.max_upload_bytes');
        if ($size < 1) throw new RuntimeException('The selected file is empty. Choose a file with content and try again.', 422);
        if ($size > $max) throw new RuntimeException('This file is ' . $this->formatBytes($size) . ', which exceeds the upload limit of ' . $this->formatBytes($max) . '.', 413);
        if (!in_array($visibility, ['public', 'private'], true)) throw new RuntimeException('Invalid file visibility.', 422);
        if ($target !== 'media') throw new RuntimeException('All application media must be uploaded through the Media Manager.', 422);
        $chunkSize = $this->effectiveChunkBytes();
        $chunks = (int) ceil($size / $chunkSize);
        $id = Str::token(32);
        $now = time();
        db()->insert('resumable_uploads', [
            'id' => $id, 'user_id' => $userId, 'target' => $target, 'filename' => $filename,
            'total_size' => $size, 'chunk_size' => $chunkSize, 'total_chunks' => $chunks,
            'received_chunks' => 0, 'chunk_hashes' => '{}', 'visibility' => $visibility,
            'category' => $category, 'created_at' => $now, 'expires_at' => $now + 86400, 'status' => 'uploading',
        ]);
        if (!mkdir($this->sessionDirectory($id), 0700, true)) {
            db()->run('DELETE FROM resumable_uploads WHERE id = ?', [$id]);
            throw new RuntimeException('Could not prepare secure upload storage.');
        }
        return ['upload_id' => $id, 'chunk_size' => $chunkSize, 'total_chunks' => $chunks, 'expires_at' => $now + 86400];
    }

    public function status(string $id, int $userId): array
    {
        $row = $this->owned($id, $userId);
        if ($row['status'] === 'complete') return ['upload_id' => $id, 'chunk_size' => (int) $row['chunk_size'], 'total_chunks' => (int) $row['total_chunks'], 'received' => range(0, max(0, (int) $row['total_chunks'] - 1)), 'received_bytes' => (int) $row['total_size'], 'complete' => true];
        $hashes = json_decode((string) $row['chunk_hashes'], true) ?: [];
        return ['upload_id' => $id, 'chunk_size' => (int) $row['chunk_size'], 'total_chunks' => (int) $row['total_chunks'], 'received' => array_map('intval', array_keys($hashes)), 'received_bytes' => array_sum(array_map(fn ($i) => min((int) $row['chunk_size'], (int) $row['total_size'] - ((int) $i * (int) $row['chunk_size'])), array_keys($hashes)))];
    }

    public function acceptChunk(string $id, int $userId, int $index, array $file, string $expectedHash): array
    {
        $row = $this->owned($id, $userId);
        if ($row['status'] !== 'uploading') throw new RuntimeException('This upload is no longer accepting chunks.', 409);
        if ($index < 0 || $index >= (int) $row['total_chunks']) throw new RuntimeException('Invalid chunk number.', 422);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new RuntimeException('The upload chunk could not be verified.', 422);
        }
        $expectedSize = min((int) $row['chunk_size'], (int) $row['total_size'] - ($index * (int) $row['chunk_size']));
        if ((int) ($file['size'] ?? 0) !== $expectedSize) throw new RuntimeException('The upload chunk has an unexpected size.', 422);
        if (!preg_match('/^[a-f0-9]{64}$/D', $expectedHash)) throw new RuntimeException('The upload chunk checksum is invalid.', 422);
        $actualHash = hash_file('sha256', (string) $file['tmp_name']);
        if (!hash_equals($expectedHash, (string) $actualHash)) throw new RuntimeException('The upload chunk failed its integrity check.', 422);

        $dir = $this->sessionDirectory($id);
        $lock = fopen($dir . DIRECTORY_SEPARATOR . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Could not lock the upload session.');
        try {
            $row = $this->owned($id, $userId);
            $hashes = json_decode((string) $row['chunk_hashes'], true) ?: [];
            $target = $dir . DIRECTORY_SEPARATOR . $index . '.part.enc';
            if (isset($hashes[(string) $index])) {
                if (!hash_equals((string) $hashes[(string) $index], $actualHash)) throw new RuntimeException('A different chunk already exists at this position.', 409);
                if (is_file($target) && (new EncryptedMediaStorage())->isEncrypted($target) && hash_equals($actualHash, $this->encryptedHash($target))) return ['received' => true, 'duplicate' => true, 'index' => $index];
                @unlink($target);
            }
            (new EncryptedMediaStorage())->encryptFile((string) $file['tmp_name'], $target);
            @chmod($target, 0600);
            $hashes[(string) $index] = $actualHash;
            db()->update('resumable_uploads', ['chunk_hashes' => json_encode($hashes), 'received_chunks' => count($hashes)], 'id = ? AND user_id = ?', [$id, $userId]);
            return ['received' => true, 'duplicate' => false, 'index' => $index];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function complete(string $id, int $userId): array
    {
        $row = $this->owned($id, $userId);
        if ($row['status'] === 'complete') {
            return (new MediaService())->find((int) $row['media_id']) ?? throw new RuntimeException('The completed media item is unavailable.', 410);
        }
        $dir = $this->sessionDirectory($id);
        $lock = fopen($dir . DIRECTORY_SEPARATOR . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Could not lock the upload session.');
        try {
            $row = $this->owned($id, $userId);
            if ($row['status'] === 'complete') return (new MediaService())->find((int) $row['media_id']) ?? throw new RuntimeException('The completed media item is unavailable.', 410);
            if ($row['status'] !== 'uploading') throw new RuntimeException('This upload is already being finalized.', 409);
            $hashes = json_decode((string) $row['chunk_hashes'], true) ?: [];
            if (count($hashes) !== (int) $row['total_chunks']) throw new RuntimeException('Some upload chunks are still missing.', 409);
            $assembled = $dir . DIRECTORY_SEPARATOR . 'assembled.tmp';
            $out = fopen($assembled, 'wb');
            if (!$out) throw new RuntimeException('Could not assemble the uploaded file.');
            try {
                for ($i = 0; $i < (int) $row['total_chunks']; $i++) {
                    $part = $dir . DIRECTORY_SEPARATOR . $i . '.part.enc';
                    $crypto = new EncryptedMediaStorage();
                    $expectedPartSize = min((int) $row['chunk_size'], (int) $row['total_size'] - ($i * (int) $row['chunk_size']));
                    if (!is_file($part) || !$crypto->isEncrypted($part) || !isset($hashes[(string) $i]) || $crypto->plaintextSize($part) !== $expectedPartSize || !hash_equals((string) $hashes[(string) $i], $this->encryptedHash($part))) {
                        throw new RuntimeException('An upload chunk is missing or failed its integrity check.', 409);
                    }
                    $crypto->streamRange($part, 0, $expectedPartSize - 1, $out);
                }
            } catch (\\Throwable $e) {
                @unlink($assembled);
                throw $e;
            } finally {
                fclose($out);
            }
            if ((int) filesize($assembled) !== (int) $row['total_size']) {
                @unlink($assembled);
                throw new RuntimeException('The assembled file size does not match the original.', 422);
            }
            $media = null;
            try {
                $media = db()->transaction(function ($db) use ($assembled, $row, $userId, &$media): array {
                    $allowed = $row['target'] === 'builder' ? [$row['category']] : null;
                    $saved = (new MediaService())->storeFromPath($assembled, (string) $row['filename'], (string) $row['visibility'], $userId, null, $allowed);
                    $media = $saved;
                    $db->update('resumable_uploads', ['status' => 'complete', 'media_id' => (int) $saved['id'], 'expires_at' => time() + 86400], 'id = ?', [$row['id']]);
                    return $saved;
                });
            } catch (\Throwable $e) {
                if (is_array($media)) {
                    try { @unlink((new MediaService())->path($media)); } catch (\Throwable) {}
                }
                throw $e;
            } finally {
                @unlink($assembled);
            }
            $this->removeDirectory($dir);
            return $media;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function cancel(string $id, int $userId): void
    {
        $this->owned($id, $userId);
        db()->run('DELETE FROM resumable_uploads WHERE id = ? AND user_id = ?', [$id, $userId]);
        $this->removeDirectory($this->sessionDirectory($id));
    }

    private function encryptedHash(string $path): string
    {
        $crypto = new EncryptedMediaStorage();
        $size = $crypto->plaintextSize($path);
        $stream = tmpfile();
        if ($stream === false) throw new RuntimeException('Could not verify encrypted upload chunk.');
        try {
            if ($size > 0) $crypto->streamRange($path, 0, $size - 1, $stream);
            rewind($stream);
            $hash = hash('sha256', stream_get_contents($stream));
            if (!is_string($hash)) throw new RuntimeException('Could not hash encrypted upload chunk.');
            return $hash;
        } finally {
            fclose($stream);
        }
    }

    private function effectiveChunkBytes(): int
    {
        $max = self::CHUNK_BYTES;
        $uploadLimit = $this->iniSizeBytes((string) ini_get('upload_max_filesize'));
        $postLimit = $this->iniSizeBytes((string) ini_get('post_max_size'));
        if ($uploadLimit > 0) $max = min($max, $uploadLimit);
        if ($postLimit > 0) $max = min($max, max(0, $postLimit - 1024 * 1024));
        $chunkSize = (int) (floor($max / (1024 * 1024)) * 1024 * 1024);
        if ($chunkSize < 1024 * 1024) {
            throw new RuntimeException('PHP upload limits are too low for resumable uploads. Configure upload_max_filesize to at least 1M and post_max_size above 2M.', 422);
        }
        return $chunkSize;
    }

    private function iniSizeBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') return 0;
        if (!preg_match('/^(\\d+(?:\\.\\d+)?)\\s*([KMGTP]?)$/i', $value, $matches)) return 0;
        $factor = match (strtoupper($matches[2])) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            'T' => 1024 ** 4,
            'P' => 1024 ** 5,
            default => 1,
        };
        return (int) ((float) $matches[1] * $factor);
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $unit = 0;
        while ($value >= 1024 && $unit < count($units) - 1) { $value /= 1024; $unit++; }
        return number_format($value, $unit === 0 ? 0 : 2) . ' ' . $units[$unit];
    }

    private function owned(string $id, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $id)) throw new RuntimeException('Invalid upload session.', 404);
        $row = db()->one('SELECT * FROM resumable_uploads WHERE id = ? AND user_id = ?', [$id, $userId]);
        if (!$row) throw new RuntimeException('Upload session not found or expired.', 404);
        if ((int) $row['expires_at'] < time()) {
            db()->run('DELETE FROM resumable_uploads WHERE id = ? AND user_id = ?', [$id, $userId]);
            $this->removeDirectory($this->sessionDirectory($id));
            throw new RuntimeException('Upload session expired. Start the upload again.', 410);
        }
        return $row;
    }

    private function sessionDirectory(string $id): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $id;
    }

    private function cleanupExpired(): void
    {
        $rows = db()->all('SELECT id FROM resumable_uploads WHERE expires_at < ?', [time()]);
        foreach ($rows as $row) $this->removeDirectory($this->sessionDirectory((string) $row['id']));
        db()->run('DELETE FROM resumable_uploads WHERE expires_at < ?', [time()]);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) return;
        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isDir()) $this->removeDirectory($entry->getPathname());
            else @unlink($entry->getPathname());
        }
        @rmdir($directory);
    }
}
