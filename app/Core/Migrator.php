<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class Migrator
{
    public function __construct(private Database $db, private string $directory, private ?string $backupDir = null)
    {
    }

    public function ensureTable(): void
    {
        $this->db->pdo()->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');
    }

    public function applied(): array
    {
        $this->ensureTable();
        return array_column($this->db->all('SELECT version FROM schema_migrations ORDER BY version'), 'version');
    }

    public function files(): array
    {
        $files = glob(rtrim($this->directory, '/') . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        return $files;
    }

    public function pending(): array
    {
        $applied = $this->applied();
        return array_values(array_filter($this->files(), fn ($f) => !in_array(basename($f, '.sql'), $applied, true)));
    }

    public function run(): array
    {
        $pending = $this->pending();
        if (!$pending) {
            return [];
        }
        $this->backup();
        $done = [];
        foreach ($pending as $file) {
            $version = basename($file, '.sql');
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException('Unable to read migration ' . $version);
            }
            $pdo = $this->db->pdo();
            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);
                $this->db->run('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)', [$version, gmdate('Y-m-d H:i:s')]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new RuntimeException('Migration ' . $version . ' failed: ' . $e->getMessage(), 0, $e);
            }
            $done[] = $version;
        }
        return $done;
    }

    private function backup(): void
    {
        $path = $this->db->path();
        if ($this->backupDir === null || !is_file($path) || filesize($path) === 0 || $this->applied() === []) {
            return;
        }
        if (!is_dir($this->backupDir) && !mkdir($this->backupDir, 0750, true) && !is_dir($this->backupDir)) {
            throw new RuntimeException('Unable to create the pre-migration backup directory.');
        }
        $target = rtrim($this->backupDir, '/\\') . '/pre-migrate-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
        try {
            $this->db->pdo()->exec("VACUUM INTO '" . str_replace("'", "''", $target) . "'");
        } catch (Throwable $e) {
            throw new RuntimeException('Unable to create a pre-migration database backup.', 0, $e);
        }
        if (!is_file($target) || (int) filesize($target) < 1) {
            @unlink($target);
            throw new RuntimeException('The pre-migration database backup is incomplete.');
        }
        if (!chmod($target, 0600)) {
            @unlink($target);
            throw new RuntimeException('Unable to secure pre-migration backup file permissions.');
        }
    }
}
