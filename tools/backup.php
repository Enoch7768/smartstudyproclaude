<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$keep = (int) (getopt('', ['keep:'])['keep'] ?? 14);
$dir = config('storage.path') . '/backups';
if (!is_dir($dir)) {
    mkdir($dir, 0750, true);
}
$target = $dir . '/smartstudypro-' . gmdate('Ymd-His') . '.sqlite';
db()->pdo()->exec("VACUUM INTO '" . str_replace("'", "''", $target) . "'");
$check = new PDO('sqlite:' . $target);
$ok = $check->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
if (!$ok) {
    unlink($target);
    fwrite(STDERR, "Backup failed the integrity check and was discarded.\n");
    exit(1);
}
chmod($target, 0640);
$files = glob($dir . '/smartstudypro-*.sqlite') ?: [];
rsort($files);
foreach (array_slice($files, $keep) as $old) {
    unlink($old);
}
echo 'Backup written: ' . basename($target) . ' (' . number_format(filesize($target) / 1024, 0) . " KB). Keeping {$keep}.\n";
echo "Uploaded files live in storage/uploads and need to be copied separately.\n";
