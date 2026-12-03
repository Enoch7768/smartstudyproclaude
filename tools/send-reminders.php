<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$result = (new App\Services\NotificationReminderService())->dispatch();
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
