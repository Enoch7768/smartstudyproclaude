<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Clock;
use App\Support\Str;

$email = 'cms-browser@example.com';
if (!db()->value('SELECT id FROM users WHERE email = ?', [$email])) {
    $now = Clock::nowUtc();
    $id = db()->insert('users', [
        'public_id' => Str::publicId(),
        'name' => 'CMS Browser QA',
        'email' => $email,
        'password_hash' => password_hash('test-password-123', PASSWORD_DEFAULT),
        'role' => 'admin',
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    db()->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
}
echo "Browser acceptance administrator ready.\n";
