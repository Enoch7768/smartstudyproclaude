<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$keep = max(1, min(100, (int) (getopt('', ['keep:'])['keep'] ?? 14)));
$dir = config('storage.path') . '/backups';
if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
    throw new RuntimeException('Unable to create the backup directory.');
}
$target = $dir . '/smartstudypro-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
try {
    db()->pdo()->exec("VACUUM INTO '" . str_replace("'", "''", $target) . "'");
    $check = new PDO('sqlite:' . $target);
    if ($check->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
        throw new RuntimeException('Backup failed the integrity check.');
    }
    if (!chmod($target, 0600)) {
        throw new RuntimeException('Unable to secure backup file permissions.');
    }
} catch (Throwable $e) {
    if (is_file($target)) {
        @unlink($target);
    }
    fwrite(STDERR, 'Backup failed: ' . $e->getMessage() . "\n");
    exit(1);
}
$files = glob($dir . '/smartstudypro-*.sqlite') ?: [];
rsort($files);
foreach (array_slice($files, $keep) as $old) {
    unlink($old);
}
echo 'Backup written: ' . basename($target) . ' (' . number_format(filesize($target) / 1024, 0) . " KB). Keeping {$keep}.\n";
echo "Uploaded files live in storage/uploads and need to be copied separately.\n";
