<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

$limit = max(1, min(100, (int) ($argv[1] ?? 25)));
$minimumAgeMinutes = max(1, min(1440, (int) ($argv[2] ?? 5)));
$result = (new App\Services\PaymentService())->reconcileStalePending($limit, $minimumAgeMinutes);
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
