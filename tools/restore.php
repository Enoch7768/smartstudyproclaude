<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

try {
    $options = getopt('', ['source:', 'target:']);
    $source = trim((string) ($options['source'] ?? ''));
    $target = trim((string) ($options['target'] ?? ''));
    if ($source === '' || $target === '') {
        throw new RuntimeException('Usage: php tools/restore.php --source=/path/to/backup-set --target=/path/outside/application');
    }
    $result = (new App\Services\BackupService())->restore($source, $target);
    echo 'Restore staged and verified at: ' . $result['path'] . PHP_EOL;
    echo 'Files: ' . (int) $result['files'] . ' · Bytes: ' . number_format((int) $result['bytes']) . PHP_EOL;
    echo 'This command did not modify the live database or uploads. Review the staged files before switching configuration.' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Restore failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
