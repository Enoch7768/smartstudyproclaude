<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

try {
    $options = getopt('', ['keep:', 'verify:']);
    $service = new App\Services\BackupService();
    if (isset($options['verify'])) {
        $result = $service->verify((string) $options['verify']);
        echo 'Backup verified: ' . (int) $result['files'] . ' files, ' . number_format((int) $result['bytes']) . " bytes.\n";
        exit(0);
    }
    $keep = max(1, min(100, (int) ($options['keep'] ?? 14)));
    $result = $service->create($keep);
    echo 'Backup written: ' . $result['path'] . ' (' . (int) $result['files'] . ' files, ' . number_format((int) $result['bytes']) . " bytes).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Backup failed: ' . $e->getMessage() . "\n");
    exit(1);
}
