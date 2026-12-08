<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\PrivatePath;
use PDO;
use RuntimeException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use Throwable;

final class BackupService
{
    private const FORMAT = 'smartstudypro-backup';
    private const VERSION = 1;
    private const INCLUDED_DIRECTORIES = ['uploads', 'published-pages'];
    private const INCLUDED_PUBLIC_DIRECTORIES = ['public-assets/published-pages'];

    public function create(int $keep = 14): array
    {
        if (db()->inTransaction()) {
            throw new RuntimeException('A backup cannot start inside an open database transaction.');
        }
        $keep = max(1, min(100, $keep));
        $storage = (string) config('storage.path');
        $root = $storage . '/backups';
        if (!is_dir($root) && !mkdir($root, 0750, true) && !is_dir($root)) {
            throw new RuntimeException('Unable to create the backup directory.');
        }
        $name = 'smartstudypro-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $target = $root . '/' . $name;
        $working = $root . '/.partial-' . $name;
        if (!mkdir($working, 0700)) {
            throw new RuntimeException('Unable to create a private backup workspace.');
        }
        try {
            $databaseDir = $working . '/database';
            if (!mkdir($databaseDir, 0700)) {
                throw new RuntimeException('Unable to create the backup database directory.');
            }
            $databaseFile = $databaseDir . '/smartstudypro.sqlite';
            $sourceDatabase = db()->path();
            if ($sourceDatabase === ':memory:' || !is_file($sourceDatabase)) {
                throw new RuntimeException('A file-backed SQLite database is required for backups.');
            }
            db()->pdo()->exec("VACUUM INTO '" . str_replace("'", "''", $databaseFile) . "'");
            $this->assertDatabase($databaseFile);
            if (!chmod($databaseFile, 0600)) {
                throw new RuntimeException('Unable to secure the backup database permissions.');
            }
            $files = [[
                'path' => 'database/smartstudypro.sqlite',
                'size' => filesize($databaseFile),
                'sha256' => hash_file('sha256', $databaseFile),
            ]];
            foreach (self::INCLUDED_DIRECTORIES as $directory) {
                $source = $storage . '/' . $directory;
                $destination = $working . '/' . $directory;
                $this->copyTree($source, $destination, $directory, $files);
            }
            foreach (self::INCLUDED_PUBLIC_DIRECTORIES as $directory) {
                $source = BASE_PATH . '/public/assets/' . substr($directory, strlen('public-assets/'));
                $destination = $working . '/' . $directory;
                $this->copyTree($source, $destination, $directory, $files);
            }
            $this->assertMediaFiles($databaseFile, $working);
            usort($files, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));
            $manifest = [
                'format' => self::FORMAT,
                'version' => self::VERSION,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'database_integrity' => 'ok',
                'files' => $files,
            ];
            $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (file_put_contents($working . '/manifest.json', $json . PHP_EOL, LOCK_EX) === false || !chmod($working . '/manifest.json', 0600)) {
                throw new RuntimeException('Unable to write the backup manifest.');
            }
            $this->verify($working);
            if (!rename($working, $target)) {
                throw new RuntimeException('Unable to finalize the backup set.');
            }
            chmod($target, 0700);
            $this->prune($root, $keep);
            return ['path' => $target, 'files' => count($files), 'bytes' => array_sum(array_column($files, 'size'))];
        } catch (Throwable $e) {
            $this->removeTree($working);
            throw $e;
        }
    }

    public function verify(string $path): array
    {
        if (is_link($path)) {
            throw new RuntimeException('Backup paths cannot be symbolic links.');
        }
        $root = realpath($path);
        if ($root === false || !is_dir($root) || is_link($root)) {
            throw new RuntimeException('Backup directory was not found.');
        }
        $manifestPath = $root . '/manifest.json';
        if (!is_file($manifestPath) || is_link($manifestPath)) {
            throw new RuntimeException('Backup manifest is missing.');
        }
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest) || ($manifest['format'] ?? null) !== self::FORMAT || (int) ($manifest['version'] ?? 0) !== self::VERSION || !is_array($manifest['files'] ?? null)) {
            throw new RuntimeException('Backup manifest format is invalid or unsupported.');
        }
        $listed = [];
        foreach ($manifest['files'] as $entry) {
            if (!is_array($entry)) {
                throw new RuntimeException('Backup manifest contains an invalid file entry.');
            }
            $relative = (string) ($entry['path'] ?? '');
            if (!$this->safeRelativePath($relative) || isset($listed[$relative])) {
                throw new RuntimeException('Backup manifest contains an invalid or duplicate path.');
            }
            $file = $root . '/' . $relative;
            if (!is_file($file) || is_link($file)) {
                throw new RuntimeException('Backup file is missing or unsafe: ' . $relative);
            }
            $size = filesize($file);
            $hash = hash_file('sha256', $file);
            if ($size !== (int) ($entry['size'] ?? -1) || !is_string($hash) || !hash_equals((string) ($entry['sha256'] ?? ''), $hash)) {
                throw new RuntimeException('Backup checksum or size mismatch: ' . $relative);
            }
            $listed[$relative] = true;
        }
        if (!isset($listed['database/smartstudypro.sqlite'])) {
            throw new RuntimeException('Backup database is not listed in the manifest.');
        }
        $actual = $this->listAllFiles($root);
        sort($actual);
        $expected = array_keys($listed);
        $expected[] = 'manifest.json';
        sort($expected);
        if ($actual !== $expected) {
            throw new RuntimeException('Backup file inventory does not match its manifest.');
        }
        $this->assertDatabase($root . '/database/smartstudypro.sqlite');
        $this->assertMediaFiles($root . '/database/smartstudypro.sqlite', $root);
        return ['created_at' => (string) ($manifest['created_at'] ?? ''), 'files' => count($listed), 'bytes' => array_sum(array_column($manifest['files'], 'size'))];
    }

    public function restore(string $source, string $target): array
    {
        $sourceRoot = realpath($source);
        if ($sourceRoot === false) {
            throw new RuntimeException('Backup source directory was not found.');
        }
        $verified = $this->verify($sourceRoot);
        $target = PrivatePath::resolve($target, 'RESTORE_TARGET');
        $base = realpath(BASE_PATH);
        $targetParent = realpath(dirname($target));
        if ($base === false || $targetParent === false || !is_writable($targetParent)) {
            throw new RuntimeException('Restore target parent must exist and be writable.');
        }
        $normalizedTarget = rtrim(str_replace('\\', '/', $target), '/');
        $normalizedBase = rtrim(str_replace('\\', '/', $base), '/');
        if (DIRECTORY_SEPARATOR === chr(92)) {
            $normalizedTarget = strtolower($normalizedTarget);
            $normalizedBase = strtolower($normalizedBase);
        }
        if ($normalizedTarget === $normalizedBase || str_starts_with($normalizedTarget, $normalizedBase . '/')) {
            throw new RuntimeException('Restore target must be outside the application directory.');
        }
        if (file_exists($target) || is_link($target)) {
            throw new RuntimeException('Restore target must not already exist.');
        }
        if (!mkdir($target, 0700)) {
            throw new RuntimeException('Unable to create the restore target directory.');
        }
        try {
            $manifest = json_decode((string) file_get_contents($sourceRoot . '/manifest.json'), true);
            foreach ($manifest['files'] as $entry) {
                $relative = (string) $entry['path'];
                if (!$this->safeRelativePath($relative)) {
                    throw new RuntimeException('Unsafe path in backup manifest.');
                }
                $destination = $target . '/' . $relative;
                $directory = dirname($destination);
                if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                    throw new RuntimeException('Unable to create restore directory.');
                }
                if (!copy($sourceRoot . '/' . $relative, $destination) || !chmod($destination, 0600)) {
                    throw new RuntimeException('Unable to restore file: ' . $relative);
                }
                if (!hash_equals((string) $entry['sha256'], (string) hash_file('sha256', $destination))) {
                    throw new RuntimeException('Restored file failed checksum validation: ' . $relative);
                }
            }
            foreach (array_merge(self::INCLUDED_DIRECTORIES, self::INCLUDED_PUBLIC_DIRECTORIES) as $directory) {
                if (!is_dir($target . '/' . $directory) && !mkdir($target . '/' . $directory, 0700, true) && !is_dir($target . '/' . $directory)) {
                    throw new RuntimeException('Unable to create an empty restored directory.');
                }
            }
            if (!copy($sourceRoot . '/manifest.json', $target . '/manifest.json')) {
                throw new RuntimeException('Unable to copy restore manifest.');
            }
            chmod($target . '/manifest.json', 0600);
            $this->assertDatabase($target . '/database/smartstudypro.sqlite');
            $this->assertMediaFiles($target . '/database/smartstudypro.sqlite', $target);
            return ['path' => $target, 'files' => $verified['files'], 'bytes' => $verified['bytes']];
        } catch (Throwable $e) {
            $this->removeTree($target);
            throw $e;
        }
    }

    private function copyTree(string $source, string $destination, string $prefix, array &$files): void
    {
        if (is_link($source)) {
            throw new RuntimeException('Backup source directory cannot be a symbolic link: ' . $prefix);
        }
        if (file_exists($source) && !is_dir($source)) {
            throw new RuntimeException('Backup source path exists but is not a directory: ' . $prefix);
        }
        if (!is_dir($source)) {
            if (!mkdir($destination, 0700, true) && !is_dir($destination)) {
                throw new RuntimeException('Unable to create empty backup directory: ' . $prefix);
            }
            return;
        }
        if (!mkdir($destination, 0700, true) && !is_dir($destination)) {
            throw new RuntimeException('Unable to create backup directory: ' . $prefix);
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $item) {
            $sourcePath = $item->getPathname();
            $relative = str_replace('\\', '/', substr($sourcePath, strlen(rtrim($source, '/\\')) + 1));
            if (!$this->safeRelativePath($prefix . '/' . $relative) || $item->isLink()) {
                throw new RuntimeException('Backup source contains an unsafe path or symbolic link.');
            }
            $destinationPath = $destination . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if ($item->isDir()) {
                if (!is_dir($destinationPath) && !mkdir($destinationPath, 0700, true) && !is_dir($destinationPath)) {
                    throw new RuntimeException('Unable to create backup subdirectory.');
                }
                continue;
            }
            if (!$item->isFile()) {
                throw new RuntimeException('Backup source contains a non-regular file.');
            }
            if (!is_dir(dirname($destinationPath)) && !mkdir(dirname($destinationPath), 0700, true) && !is_dir(dirname($destinationPath))) {
                throw new RuntimeException('Unable to create backup file directory.');
            }
            $before = hash_file('sha256', $sourcePath);
            if (!copy($sourcePath, $destinationPath)) {
                throw new RuntimeException('Unable to copy uploaded file into backup.');
            }
            $after = hash_file('sha256', $sourcePath);
            $copied = hash_file('sha256', $destinationPath);
            if (!is_string($before) || !is_string($after) || !is_string($copied) || !hash_equals($before, $after) || !hash_equals($before, $copied)) {
                throw new RuntimeException('A source file changed while the backup was being created.');
            }
            if (!chmod($destinationPath, 0600)) {
                throw new RuntimeException('Unable to secure a copied backup file.');
            }
            $files[] = ['path' => $prefix . '/' . $relative, 'size' => filesize($destinationPath), 'sha256' => $copied];
        }
    }

    private function listAllFiles(string $root): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isLink() || !$item->isFile()) {
                throw new RuntimeException('Backup contains a symbolic link or non-regular file.');
            }
            $relative = str_replace(chr(92), '/', substr($item->getPathname(), strlen(rtrim($root, DIRECTORY_SEPARATOR . '/')) + 1));
            if ($relative !== 'manifest.json' && !$this->safeRelativePath($relative)) {
                throw new RuntimeException('Backup contains an unexpected file path.');
            }
            $files[] = $relative;
        }
        return $files;
    }

    private function listFiles(string $root, string $prefix): array
    {
        if (!file_exists($root)) {
            return [];
        }
        if (is_link($root) || !is_dir($root)) {
            throw new RuntimeException('Backup contains an unsafe directory.');
        }
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isLink() || !$item->isFile()) {
                throw new RuntimeException('Backup contains a symbolic link or non-regular file.');
            }
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen(rtrim($root, '/\\')) + 1));
            $files[] = $prefix . '/' . $relative;
        }
        return $files;
    }

    private function assertMediaFiles(string $databasePath, string $backupRoot): void
    {
        $pdo = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        foreach ($pdo->query('SELECT storage_path FROM media_files')->fetchAll(PDO::FETCH_COLUMN) as $relative) {
            $relative = (string) $relative;
            if (!$this->safeRelativePath($relative) || !str_starts_with($relative, 'uploads/')) {
                throw new RuntimeException('Database references an unsupported private media path.');
            }
            $path = $backupRoot . '/' . $relative;
            if (!is_file($path) || is_link($path)) {
                throw new RuntimeException('A media file referenced by the database is missing from the backup: ' . $relative);
            }
        }
    }

    private function assertDatabase(string $path): void
    {
        $pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ((string) $pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new RuntimeException('Backup database failed SQLite integrity_check.');
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('Backup database contains foreign-key violations.');
        }
    }

    private function safeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/') || preg_match('#(^|/)\.\.?(/|$)#', $path)) {
            return false;
        }
        return $path === 'database/smartstudypro.sqlite'
            || str_starts_with($path, 'uploads/')
            || str_starts_with($path, 'published-pages/')
            || str_starts_with($path, 'public-assets/published-pages/');
    }

    private function prune(string $root, int $keep): void
    {
        $directories = glob($root . '/smartstudypro-*', GLOB_ONLYDIR) ?: [];
        rsort($directories, SORT_STRING);
        foreach (array_slice($directories, $keep) as $directory) {
            $this->removeTree($directory);
        }
    }

    private function removeTree(string $path): void
    {
        if (!file_exists($path) || is_link($path)) {
            return;
        }
        if (is_file($path)) {
            @unlink($path);
            return;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($path);
    }
}
