<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

$limit = max(1, min(100, (int) ($argv[1] ?? 25)));
$result = (new App\Services\NotificationOutboxService())->dispatch($limit);
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
