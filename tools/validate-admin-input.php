<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$email = strtolower(trim((string) (getenv('SSP_ADMIN_EMAIL') ?: '')));
$name = trim((string) (getenv('SSP_ADMIN_NAME') ?: ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
    fwrite(STDERR, "Enter a valid administrator name and email address.\n");
    exit(1);
}
