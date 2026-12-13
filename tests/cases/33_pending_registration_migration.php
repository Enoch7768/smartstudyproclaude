<?php

T::group('Migration 039-040: legacy pending registrations preserve verification state');
$migrationDb = new PDO('sqlite::memory:');
$migrationDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$migrationDb->exec('PRAGMA foreign_keys = ON');
$migrationDb->exec("CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    phone TEXT,
    role TEXT NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
)");
$migrationDb->exec("CREATE TABLE email_verification_tokens (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    verified_at TEXT,
    created_at TEXT NOT NULL
)");
$now = gmdate('Y-m-d H:i:s');
$validExpiry = gmdate('Y-m-d H:i:s', time() + 3600);
$expired = gmdate('Y-m-d H:i:s', time() - 3600);
$users = [
    ['Legacy Student', 'legacy-student@example.test', 'student', 'pending_verification'],
    ['Legacy Administrator', 'legacy-admin@example.test', 'admin', 'pending_verification'],
    ['Legacy Without Token', 'legacy-no-token@example.test', 'student', 'pending_verification'],
    ['Already Active', 'active-user@example.test', 'student', 'active'],
];
$insertUser = $migrationDb->prepare('INSERT INTO users (id,name,email,password_hash,phone,role,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ($users as $index => $user) {
    $insertUser->execute([$index + 1, $user[0], $user[1], 'test-password-hash', null, $user[2], $user[3], $now, $now]);
}
$insertToken = $migrationDb->prepare('INSERT INTO email_verification_tokens (user_id,token_hash,expires_at,verified_at,created_at) VALUES (?,?,?,?,?)');
$insertToken->execute([1, hash('sha256', 'valid-student-token'), $validExpiry, null, $now]);
$insertToken->execute([2, hash('sha256', 'expired-admin-token'), $expired, null, $now]);
$base = dirname(__DIR__, 2);
$migrationDb->exec((string) file_get_contents($base . '/database/migrations/039_pending_email_registrations.sql'));
$migrationDb->exec((string) file_get_contents($base . '/database/migrations/040_move_legacy_unverified_users.sql'));

$student = $migrationDb->query("SELECT * FROM pending_registrations WHERE email = 'legacy-student@example.test'")->fetch(PDO::FETCH_ASSOC);
T::ok(is_array($student), 'legacy pending student is moved out of the users table');
T::eq($student['role'], 'student', 'legacy student role is preserved');
T::eq($student['expires_at'], $validExpiry, 'valid verification token expiry is preserved on the pending registration');
T::eq((int) $migrationDb->query("SELECT COUNT(*) FROM pending_registration_tokens WHERE pending_registration_id = " . (int) $student['id'] . " AND token_hash = '" . hash('sha256', 'valid-student-token') . "'")->fetchColumn(), 1, 'valid unexpired verification token is transferred without changing its hash');

$admin = $migrationDb->query("SELECT * FROM pending_registrations WHERE email = 'legacy-admin@example.test'")->fetch(PDO::FETCH_ASSOC);
T::ok(is_array($admin), 'legacy pending administrator is moved into the pending-registration flow');
T::eq($admin['role'], 'admin', 'legacy administrator role is preserved');
T::ok((new DateTimeImmutable($admin['expires_at'], new DateTimeZone('UTC')))->getTimestamp() >= time() + 23 * 3600, 'administrator without a valid token receives a fresh one-day registration window');
T::eq((int) $migrationDb->query("SELECT COUNT(*) FROM pending_registration_tokens WHERE token_hash = '" . hash('sha256', 'expired-admin-token') . "'")->fetchColumn(), 0, 'expired verification tokens are not transferred');

$withoutToken = $migrationDb->query("SELECT * FROM pending_registrations WHERE email = 'legacy-no-token@example.test'")->fetch(PDO::FETCH_ASSOC);
T::ok(is_array($withoutToken), 'legacy pending registration without tokens is retained for the resend flow');
T::eq((int) $migrationDb->query("SELECT COUNT(*) FROM pending_registration_tokens WHERE pending_registration_id = " . (int) $withoutToken['id'])->fetchColumn(), 0, 'no token is fabricated for an unverified account');
T::eq((int) $migrationDb->query("SELECT COUNT(*) FROM users WHERE status = 'pending_verification'")->fetchColumn(), 0, 'legacy pending users are removed after transfer');
T::eq((int) $migrationDb->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(), 1, 'already-active accounts remain untouched');

$caseCollisionBlocked = false;
try {
    $migrationDb->prepare('INSERT INTO pending_registrations (name,email,password_hash,role,expires_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?)')
        ->execute(['Collision', 'LEGACY-STUDENT@EXAMPLE.TEST', 'hash', 'student', $validExpiry, $now, $now]);
} catch (PDOException) {
    $caseCollisionBlocked = true;
}
T::ok($caseCollisionBlocked, 'pending registration email uniqueness is case-insensitive');
T::eq($migrationDb->query('PRAGMA foreign_key_check')->fetchAll(), [], 'migration leaves no broken foreign-key references');
