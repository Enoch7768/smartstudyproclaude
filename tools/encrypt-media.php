<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\EncryptedMediaStorage;
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command is CLI-only.\n");
    exit(1);
}

$confirm = in_array('--confirm', $argv, true);
if (!$confirm) {
    fwrite(STDERR, "DRY RUN. Review the count, take a verified backup, configure MEDIA_ENCRYPTION_KEYS, then rerun with --confirm.\n");
}
$storage = new EncryptedMediaStorage();
$rows = db()->all('SELECT id, storage_path, size_bytes FROM media_files ORDER BY id');
$encrypted = 0;
$legacy = 0;
foreach ($rows as $row) {
    $relative = (string) $row['storage_path'];
    if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/') || str_contains($relative, '\\')) {
        throw new RuntimeException('Unsafe media storage path encountered; migration stopped.');
    }
    $path = rtrim((string) config('storage.path'), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
    if (!is_file($path) || is_link($path)) {
        throw new RuntimeException('A media file is missing or unsafe: media ID ' . (int) $row['id']);
    }
    if ($storage->isEncrypted($path)) {
        $encrypted++;
        continue;
    }
    $legacy++;
    if (!$confirm) {
        fwrite(STDOUT, "Would encrypt media ID " . (int) $row['id'] . " (" . (int) $row['size_bytes'] . " bytes)\n");
        continue;
    }
    $tmp = $path . '.encrypting-' . bin2hex(random_bytes(8));
    $old = $path . '.plaintext-backup-' . bin2hex(random_bytes(8));
    $beforeHash = hash_file('sha256', $path);
    $storage->encryptFile($path, $tmp);
    $plainSize = $storage->plaintextSize($tmp);
    if ($plainSize !== (int) $row['size_bytes']) {
        @unlink($tmp);
        throw new RuntimeException('Encrypted media size verification failed for media ID ' . (int) $row['id']);
    }
    $verify = tmpfile();
    if ($verify === false) {
        @unlink($tmp);
        throw new RuntimeException('Unable to allocate migration verification stream.');
    }
    try {
        if ($plainSize > 0) $storage->streamRange($tmp, 0, $plainSize - 1, $verify);
        rewind($verify);
        $hashContext = hash_init('sha256');
        hash_update_stream($hashContext, $verify);
        $afterHash = hash_final($hashContext);
    } finally {
        fclose($verify);
    }
    if (!is_string($beforeHash) || !hash_equals($beforeHash, $afterHash)) {
        @unlink($tmp);
        throw new RuntimeException('Encrypted media integrity verification failed for media ID ' . (int) $row['id']);
    }
    if (!rename($path, $old)) {
        @unlink($tmp);
        throw new RuntimeException('Could not stage original media for atomic replacement.');
    }
    if (!rename($tmp, $path)) {
        @rename($old, $path);
        @unlink($tmp);
        throw new RuntimeException('Could not install encrypted media; original was restored.');
    }
    @chmod($path, 0640);
    @unlink($old);
    fwrite(STDOUT, "Encrypted media ID " . (int) $row['id'] . "\n");
}
fwrite(STDOUT, "Media encryption migration " . ($confirm ? "complete" : "dry run") . ": " . $legacy . " legacy, " . $encrypted . " already encrypted.\n");
