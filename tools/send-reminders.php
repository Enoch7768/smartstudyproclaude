<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

$now = App\Support\Clock::nowUtc();
app('rate')->purge();
db()->run('DELETE FROM password_resets WHERE used_at IS NOT NULL OR expires_at <= ?', [$now]);
db()->run('DELETE FROM email_verification_tokens WHERE verified_at IS NOT NULL OR expires_at <= ?', [$now]);
$result = (new App\Services\NotificationReminderService())->dispatch();
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
