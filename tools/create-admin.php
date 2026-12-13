<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$opts = getopt('', ['email:', 'name:', 'password-stdin']);
$email = strtolower(trim((string) ($opts['email'] ?? '')));
$name = trim((string) ($opts['name'] ?? 'Administrator'));
$password = '';
if (isset($opts['password-stdin'])) {
    $input = fgets(STDIN);
    $password = $input === false ? '' : rtrim($input, "\r\n");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\\x00-\\x1F\\x7F]/', $name)) {
    fwrite(STDERR, "Usage: php tools/create-admin.php --email=you@example.com --name=\"Your Name\" --password-stdin\n");
    exit(1);
}
if ($password === '' && !isset($opts['password-stdin'])) {
    fwrite(STDERR, "A password is required.\n");
    exit(1);
}
if (mb_strlen($password) < 10 || mb_strlen($password) > 200) {
    fwrite(STDERR, "Password must be between 10 and 200 characters.\n");
    exit(1);
}
try {
    auth()->registerAdmin(['name' => $name, 'email' => $email, 'password' => $password]);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
echo "Administrator registration is pending email verification.\n";
echo "A one-time verification link has been sent to: {$email}\n";
