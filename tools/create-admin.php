<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Clock;
use App\Support\Str;

$opts = getopt('', ['email:', 'name:', 'password:', 'password-stdin']);
$email = strtolower(trim((string) ($opts['email'] ?? '')));
$name = trim((string) ($opts['name'] ?? 'Administrator'));
$password = (string) ($opts['password'] ?? '');
if (isset($opts['password-stdin'])) {
    $input = fgets(STDIN);
    $password = $input === false ? '' : rtrim($input, "\r\n");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/create-admin.php --email=you@example.com --name=\"Your Name\" [--password=... | --password-stdin]\n");
    exit(1);
}
if ($password === '' && !isset($opts['password-stdin'])) {
    $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
    $generated = true;
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}
$existingAdmin = db()->one("SELECT email FROM users WHERE role = 'admin'");
if ($existingAdmin && strtolower($existingAdmin['email']) !== $email) {
    fwrite(STDERR, "An administrator already exists ({$existingAdmin['email']}). Only one is allowed.\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
$now = Clock::nowUtc();
$user = db()->one('SELECT id FROM users WHERE email = ?', [$email]);
if ($user) {
    db()->update('users', ['role' => 'admin', 'status' => 'active', 'email_verified_at' => $now, 'password_hash' => $hash, 'updated_at' => $now], 'id = ?', [$user['id']]);
    echo "Existing account promoted to administrator and password reset.\n";
} else {
    $id = db()->insert('users', ['public_id' => Str::publicId(), 'name' => $name, 'email' => $email, 'password_hash' => $hash, 'role' => 'admin', 'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
    echo "Administrator created.\n";
}
echo "Email: {$email}\n";
if (!empty($generated)) {
    echo "Temporary password: {$password}\nChange it after signing in.\n";
}
