<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\EncryptedMediaStorage;
use App\Services\MediaService;
use App\Services\Mp4FastStart;

$media = new MediaService();
$crypto = new EncryptedMediaStorage();
$changed = 0;
$skipped = 0;
foreach (db()->all("SELECT * FROM media_files WHERE extension IN ('mp4','m4v','mov','m4a')") as $row) {
    $plain = null;
    $fast = null;
    try {
        $path = $media->path($row);
        $plain = tempnam(sys_get_temp_dir(), 'sspm');
        if (!$crypto->isEncrypted($path)) {
            $skipped++;
            continue;
        }
        $out = fopen($plain, 'wb');
        $crypto->streamRange($path, 0, $crypto->plaintextSize($path) - 1, $out);
        fclose($out);
        $fast = (new Mp4FastStart())->rewrite($plain);
        if ($fast !== null) {
            @unlink($path . '.new');
            $crypto->encryptFile($fast, $path . '.new');
            $check = tmpfile();
            $crypto->streamRange($path . '.new', 0, $crypto->plaintextSize($path . '.new') - 1, $check);
            rewind($check);
            $hash = hash_init('sha256');
            hash_update_stream($hash, $check);
            fclose($check);
            if (!hash_equals(hash_file('sha256', $fast), hash_final($hash)) || !rename($path . '.new', $path)) {
                @unlink($path . '.new');
                throw new RuntimeException('Verification failed, original file kept.');
            }
            @chmod($path, 0640);
            $changed++;
            echo 'Optimised ' . $row['original_name'] . PHP_EOL;
        }
    } catch (Throwable $e) {
        fwrite(STDERR, $row['original_name'] . ': ' . $e->getMessage() . PHP_EOL);
    } finally {
        foreach ([$plain, $fast] as $file) {
            if ($file !== null) {
                @unlink($file);
            }
        }
    }
}
echo $changed . " file(s) optimised.\n";
if ($skipped) {
    echo $skipped . " unencrypted file(s) skipped. Run tools/encrypt-media.php --confirm first, then run this again.\n";
}
