<?php

T::group('Auth: registration, login, throttling, reset');
T::fresh();
$c = new Client();
$c->csrf();
$c->post('/register', ['name' => 'Amina K', 'email' => 'amina@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1']);
T::eq($c->loc(), '/verify-email', 'registration directs the student to email verification');
T::ok(empty($c->store['uid']), 'registration does not authenticate an unverified email');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 0, 'registration creates no account before email verification');
$pending = db()->one('SELECT * FROM pending_registrations WHERE email = ?', ['amina@example.com']);
T::ok($pending !== null, 'registration is held outside the users table until verification');
T::eq($pending['role'], 'student', 'public registration is always student role');
T::ok(str_starts_with($pending['password_hash'], chr(36) . '2y' . chr(36)), 'pending password is stored as bcrypt');
T::lacks(json_encode($pending), 'secret-pass-1', 'plain password is not stored');
$verificationFiles = glob(T::$tmp . '/storage/mail/*.txt') ?: [];
T::eq(count($verificationFiles), 1, 'registration sends a verification email');
preg_match('#/verify-email/([a-f0-9]{64})#', (string) file_get_contents($verificationFiles[0]), $verificationMatch);
$verificationToken = $verificationMatch[1] ?? '';
T::ok($verificationToken !== '', 'verification email contains a 256-bit token');
T::ok(!db()->value('SELECT 1 FROM email_verification_tokens WHERE token_hash = ?', [$verificationToken]), 'raw verification token is never stored');
$scannerVisit = $c->get('/verify-email/' . $verificationToken);
T::eq($scannerVisit->status, 200, 'email scanners can safely open a verification link');
T::contains($scannerVisit->body, 'Choose your account password', 'verification landing page asks the mailbox owner to set a password');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 0, 'opening a verification link never activates the account');
$pendingLogin = $c->login('amina@example.com', 'secret-pass-1');
T::eq($pendingLogin->status, 302, 'unverified registrations cannot sign in');
$c->follow();
T::contains($c->body(), 'email or password is incorrect', 'an uncreated account cannot authenticate');
$c->post('/verify-email/resend', ['email' => 'amina@example.com']);
$verificationFiles = glob(T::$tmp . '/storage/mail/*.txt') ?: [];
T::eq(count($verificationFiles), 2, 'a pending account can request a replacement verification email');
$activeVerification = db()->one('SELECT token_hash FROM pending_registration_tokens WHERE pending_registration_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1', [$pending['id']]);
$replacementToken = '';
foreach ($verificationFiles as $verificationFile) {
    if (preg_match('#/verify-email/([a-f0-9]{64})#', (string) file_get_contents($verificationFile), $replacementMatch)
        && hash('sha256', $replacementMatch[1]) === ($activeVerification['token_hash'] ?? null)) {
        $replacementToken = $replacementMatch[1];
        break;
    }
}
T::ok($replacementToken !== '', 'replacement verification email contains the active token');
T::ok((bool) db()->value('SELECT used_at FROM pending_registration_tokens WHERE token_hash = ?', [hash('sha256', $verificationToken)]), 'resending invalidates the previous verification token');
$c->post('/verify-email/resend', ['email' => 'unknown@example.com']);
T::contains($c->flashText(), 'If that address needs verification', 'verification resend does not disclose whether an email exists');
T::eq(count(glob(T::$tmp . '/storage/mail/*.txt') ?: []), 2, 'unknown email resend does not send a message');
T::eq($c->get('/verify-email/' . $verificationToken)->status, 302, 'replaced verification token cannot activate the account');
T::eq($c->get('/verify-email/' . $replacementToken)->status, 200, 'valid verification link shows the password confirmation page');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 0, 'valid GET requests still do not activate accounts');
$c->post('/verify-email/' . $replacementToken, ['password' => 'mailbox-owner-password-456', 'password_confirmation' => 'mailbox-owner-password-456']);
T::eq($c->loc(), '/login', 'deliberate password submission completes email verification');
$u = db()->one('SELECT * FROM users WHERE email = ?', ['amina@example.com']);
T::ok($u !== null, 'email verification creates the account');
T::eq($u['status'], 'active', 'newly verified account is active');
T::ok(!empty($u['email_verified_at']), 'email verification records its timestamp');
T::ok(password_verify('mailbox-owner-password-456', $u['password_hash']), 'mailbox owner password replaces the registrant-supplied password');
T::ok(!password_verify('secret-pass-1', $u['password_hash']), 'registrant-supplied password cannot be used after verification');
T::eq((int) db()->value('SELECT COUNT(*) FROM pending_registrations WHERE email = ?', ['amina@example.com']), 0, 'pending registration is removed after verification');
$policyRows = db()->all('SELECT policy_type, policy_version, source FROM user_policy_acceptances WHERE user_id = ? ORDER BY policy_type', [(int) $u['id']]);
T::eq(count($policyRows), 2, 'policy acceptance is recorded when account is created');
T::eq(array_column($policyRows, 'policy_type'), ['privacy_notice', 'terms'], 'both policy records have distinct types');
$c->login('amina@example.com', 'mailbox-owner-password-456');
$c->follow();
T::eq($c->get('/dashboard')->status, 200, 'verified student can open dashboard');
T::contains($c->body(), 'Amina', 'dashboard greets by first name');

$c2 = new Client();
$c2->csrf();
$c2->post('/register', ['name' => 'Dup', 'email' => 'AMINA@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1']);
$c2->follow();
T::contains($c2->body(), 'already registered or awaiting verification', 'duplicate email (case-insensitive) is rejected with accurate registration guidance');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 1, 'no duplicate user row created');

$c3 = new Client();
$c3->csrf();
$c3->post('/register', ['name' => 'Role Hack', 'email' => 'hack@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1', 'role' => 'admin']);
T::eq(db()->value('SELECT role FROM pending_registrations WHERE email = ?', ['hack@example.com']), 'student', 'role field in registration is ignored (no privilege escalation)');
$c4 = new Client();
$c4->csrf();
$c4->post('/register', ['name' => 'Weak', 'email' => 'weak@example.com', 'password' => 'short', 'password_confirmation' => 'short', 'terms' => '1']);
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['weak@example.com']), 0, 'short passwords are rejected');

$sid = $c->store['_csrf'];
$oldHash = hash('sha256', $c->store['auth_token']);
$c->store['mfa_totp_setup_uri'] = 'otpauth://totp/private';
$c->store['mfa_totp_setup_secret'] = 'PRIVATESECRET';
$c->store['mfa_recovery_codes_once'] = ['PRIVATE-CODE'];
$c->store['google_oauth_verifier'] = 'PRIVATE-VERIFIER';
$c->post('/logout');
T::ok(empty($c->store['uid']), 'logout clears the session identity');
T::ok($c->store['_csrf'] !== $sid, 'CSRF token rotates on logout');
T::ok(!db()->value('SELECT 1 FROM user_sessions WHERE session_token_hash = ?', [$oldHash]), 'server-side session row is removed on logout');
foreach (['mfa_totp_setup_uri', 'mfa_totp_setup_secret', 'mfa_recovery_codes_once', 'google_oauth_verifier'] as $sensitiveKey) {
    T::ok(!array_key_exists($sensitiveKey, $c->store), 'logout clears sensitive transient state: ' . $sensitiveKey);
}

$c = new Client();
$c->login('amina@example.com', 'wrong');
$c->follow();
T::contains($c->body(), 'email or password is incorrect', 'wrong password gives a generic message');
$c->login('nobody@example.com', 'wrong');
$c->follow();
T::contains($c->body(), 'email or password is incorrect', 'unknown email gives the same generic message');
for ($i = 0; $i < 5; $i++) {
    $c->login('amina@example.com', 'bad' . $i);
}
$c->login('amina@example.com', 'secret-pass-1');
$c->follow();
T::contains($c->body(), 'Too many sign-in attempts', 'repeated failures from one email and IP pair are throttled');
$c = new Client();
$c->ip = '10.0.0.77';
$c->login('amina@example.com', 'mailbox-owner-password-456');
T::eq($c->loc(), '/dashboard', 'a different IP can still sign in after another IP exhausts its email pair limit');

T::group('Auth: distributed account-level login ceiling');
T::fresh();
make_user('admin-lock@example.com', 'Protected Admin', 'admin', 'active', 'admin-correct-password');
for ($i = 1; $i <= 20; $i++) {
    $attacker = new Client();
    $attacker->ip = '10.20.0.' . $i;
    $attacker->login('admin-lock@example.com', 'wrong-password-' . $i);
}
$adminOwner = new Client();
$adminOwner->ip = '10.21.0.1';
$adminOwner->login('admin-lock@example.com', 'admin-correct-password');
$adminOwner->follow();
T::contains($adminOwner->body(), 'Too many sign-in attempts', 'the higher account-wide ceiling still slows distributed password guessing');
make_user('independent-lock-test@example.test', 'Other account', 'student', 'active', 'secret-pass-1');
$c = new Client();
$c->ip = '10.9.9.9';
$c->login('independent-lock-test@example.test', 'secret-pass-1');
T::eq($c->loc(), '/dashboard', 'other accounts are not affected by the lock');

T::fresh();
make_user('stu@example.com');
make_user('boss@example.com', 'Boss', 'admin');
make_user('sus@example.com', 'Suspended', 'student', 'suspended');
$c = new Client();
$c->login('sus@example.com');
$c->follow();
T::contains($c->body(), 'not active', 'suspended accounts cannot sign in');
T::ok(empty($c->store['uid']), 'suspended account gets no session');

$c = new Client();
$c->login('stu@example.com');
$token = $c->store['auth_token'];
T::ok(strlen($token) === 64, 'session token is 256-bit random');
T::ok((bool) db()->value('SELECT 1 FROM user_sessions WHERE session_token_hash = ?', [hash('sha256', $token)]), 'only the token hash is stored server-side');
db()->run('UPDATE users SET status = ? WHERE email = ?', ['suspended', 'stu@example.com']);
T::eq($c->get('/dashboard')->status, 302, 'suspending a user invalidates their live session on the next request');
T::contains($c->loc(), '/login', 'suspended user is sent to sign in');

T::group('Auth: access control matrix');
T::fresh();
make_user('stu@example.com');
make_user('boss@example.com', 'Boss', 'admin');
make_user('dev@example.com', 'Dev', 'student');
$guest = new Client();
$student = new Client();
$student->login('stu@example.com');
$admin = new Client();
$admin->login('boss@example.com');
$dev = new Client();
$dev->login('dev@example.com');
$cases = [
    ['/dashboard', 302, 200, 200],
    ['/dashboard/orders', 302, 200, 200],
    ['/dashboard/library', 302, 200, 200],
    ['/dashboard/ai', 302, 200, 200],
    ['/checkout', 302, 302, 302],
    ['/admin', 302, 403, 200],
    ['/admin/courses', 302, 403, 200],
    ['/admin/orders', 302, 403, 200],
    ['/admin/users', 302, 403, 200],
    ['/admin/pages', 302, 403, 200],
    ['/admin/settings', 302, 403, 200],
    ['/admin/diagnostics', 404, 404, 404],
];
foreach ($cases as [$path, $g, $s, $a]) {
    T::eq($guest->get($path)->status, $g, "guest   {$path}");
    T::eq($student->get($path)->status, $s, "student {$path}");
    T::eq($admin->get($path)->status, $a, "admin   {$path}");
}
T::eq($dev->get('/admin/diagnostics')->status, 200, 'developer email can open diagnostics (not admin role needed)');
T::eq($dev->get('/admin')->status, 403, 'developer without admin role is still blocked from admin');
$guest->get('/admin');
T::eq($guest->loc(), '/login', 'guest is redirected to sign in for admin');
$r = $student->request('POST', '/admin/courses', ['_csrf' => $student->csrf(), 'title' => 'x']);
T::eq($r->status, 403, 'student cannot POST to admin endpoints');

T::group('Auth: password reset');
T::fresh();
make_user('reset@example.com', 'Reset Me');
$c = new Client();
$c->csrf();
$c->post('/forgot-password', ['email' => 'reset@example.com']);
$files = glob(T::$tmp . '/storage/mail/*.txt');
T::eq(count($files), 1, 'reset email is produced for a real account');
preg_match('#/reset-password/([a-f0-9]{64})#', file_get_contents($files[0]), $m);
$token = $m[1] ?? '';
T::ok($token !== '', 'reset email contains a 256-bit token link');
T::ok(!db()->value('SELECT 1 FROM password_resets WHERE token_hash = ?', [$token]), 'raw token is not stored in the database');
$c->post('/forgot-password', ['email' => 'ghost@example.com']);
T::eq(count(glob(T::$tmp . '/storage/mail/*.txt')), 1, 'no email for unknown address');
T::contains($c->flashText(), 'If that email has an account', 'response does not reveal whether the email exists');
T::eq($c->get('/reset-password/' . $token)->status, 200, 'valid token shows the reset form');
$c->post('/reset-password/' . $token, ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass']);
$c2 = new Client();
$c2->login('reset@example.com', 'brand-new-pass');
T::eq($c2->loc(), '/dashboard', 'new password works');
$c->post('/reset-password/' . $token, ['password' => 'another-pass-1', 'password_confirmation' => 'another-pass-1']);
$c3 = new Client();
$c3->login('reset@example.com', 'another-pass-1');
T::ok($c3->loc() !== '/dashboard', 'a reset token cannot be reused');
T::eq($c->get('/reset-password/' . str_repeat('a', 64))->status, 302, 'invalid token is refused');
$reset2 = make_user('reset2@example.com', 'Reset Two');
$firstIssued = auth()->requestPasswordReset('reset2@example.com');
$secondIssued = auth()->requestPasswordReset('reset2@example.com');
T::ok(is_string($firstIssued) && is_string($secondIssued) && $firstIssued !== $secondIssued, 'a repeated password reset request issues a new token');
T::eq(auth()->validResetToken($firstIssued), null, 'a new password reset request invalidates the earlier token');
T::ok(auth()->validResetToken($secondIssued) !== null, 'the newest password reset token remains valid');

T::group('Auth: DB-level single administrator');
T::fresh();
make_user('one@example.com', 'One', 'admin');
$threw = false;
try {
    make_user('two@example.com', 'Two', 'admin');
} catch (Throwable $e) {
    $threw = true;
}
T::ok($threw, 'database refuses a second administrator');


T::group('Auth: administrator account waits for email verification');
T::fresh();
auth()->registerAdmin(['name' => 'Setup Administrator', 'email' => 'setup-admin@example.com', 'password' => 'secure-admin-password-123']);
T::eq((int) db()->value("SELECT COUNT(*) FROM users WHERE role = 'admin'"), 0, 'setup does not create an administrator before email verification');
$pendingAdmin = db()->one('SELECT * FROM pending_registrations WHERE email = ?', ['setup-admin@example.com']);
T::eq($pendingAdmin['role'], 'admin', 'setup administrator is held as a pending registration');
$adminMail = (glob(T::$tmp . '/storage/mail/*.txt') ?: []);
T::eq(count($adminMail), 1, 'setup administrator receives a verification email');
preg_match('#/verify-email/([a-f0-9]{64})#', (string) file_get_contents($adminMail[0]), $adminTokenMatch);
$adminVerificationToken = $adminTokenMatch[1] ?? '';
T::ok($adminVerificationToken !== '', 'setup administrator email contains a verification token');
T::ok(auth()->validEmailVerificationToken($adminVerificationToken), 'administrator verification token is valid without being consumed by a visit');
T::ok(auth()->verifyEmail($adminVerificationToken, 'mailbox-admin-password-789'), 'administrator registration completes only after a new password is chosen');
$verifiedAdmin = db()->one('SELECT * FROM users WHERE email = ?', ['setup-admin@example.com']);
T::eq($verifiedAdmin['role'], 'admin', 'verified setup registration creates the administrator role');
T::eq($verifiedAdmin['status'], 'active', 'verified administrator is active');
T::ok(password_verify('mailbox-admin-password-789', $verifiedAdmin['password_hash']), 'administrator mailbox owner chooses the password at verification');
T::ok(!password_verify('secure-admin-password-123', $verifiedAdmin['password_hash']), 'administrator registrant password is replaced at verification');
T::eq((int) db()->value('SELECT COUNT(*) FROM pending_registrations WHERE email = ?', ['setup-admin@example.com']), 0, 'pending administrator registration is removed after verification');

T::group('Auth: Google identity linking');
T::fresh();
$googleClaims = [
    'sub' => 'google-subject-001',
    'email' => 'google.student@gmail.com',
    'name' => 'Google Student',
    'email_authoritative' => true,
];
$googleResult = auth()->googleLogin($googleClaims);
T::ok($googleResult['ok'] && $googleResult['verified'], 'verified Google identity creates a verified account');
T::eq(db()->value('SELECT status FROM users WHERE email = ?', ['google.student@gmail.com']), 'active', 'authoritative Google email activates account');
T::ok((bool) db()->value('SELECT 1 FROM user_identities WHERE provider = ? AND provider_user_id = ?', ['google', 'google-subject-001']), 'Google subject is stored as a provider identity');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['google.student@gmail.com']), 1, 'Google identity creates only one user');
$googleAgain = auth()->googleLogin($googleClaims);
T::ok($googleAgain['ok'], 'returning Google identity signs in to the same account');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['google.student@gmail.com']), 1, 'returning Google identity does not create another account');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_identities WHERE user_id = ?', [$googleResult['user']['id']]), 1, 'provider identity is not duplicated');

T::fresh();
$untrustedGoogle = auth()->googleLogin([
    'sub' => 'google-external-002',
    'email' => 'learner@school.example',
    'name' => 'External Learner',
    'email_authoritative' => false,
]);
T::ok(!$untrustedGoogle['ok'] && $untrustedGoogle['reason'] === 'email_unverified', 'non-authoritative Google email is rejected');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['learner@school.example']), 0, 'unverified Google identity creates no account');
T::ok(empty(session()->get('uid')), 'unverified Google identity receives no authenticated session');
T::eq(count(glob(T::$tmp . '/storage/mail/*.txt') ?: []), 0, 'unverified Google identity does not send a registration email');

T::fresh();
make_user('existing@example.com', 'Existing User');
$conflict = auth()->googleLogin([
    'sub' => 'google-untrusted-existing',
    'email' => 'existing@example.com',
    'name' => 'Existing User',
    'email_authoritative' => false,
]);
T::ok(!$conflict['ok'] && $conflict['reason'] === 'email_conflict', 'non-authoritative Google identity cannot silently link to an existing account');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_identities'), 0, 'rejected Google identity is not linked');

T::fresh();
auth()->register([
    'name' => 'Pending Learner',
    'email' => 'pending-google@example.com',
    'password' => 'pending-password-123',
]);
$pendingGoogle = auth()->googleLogin([
    'sub' => 'google-pending-003',
    'email' => 'pending-google@example.com',
    'name' => 'Pending Learner',
    'email_authoritative' => true,
]);
T::ok(!$pendingGoogle['ok'] && $pendingGoogle['reason'] === 'pending_registration', 'Google sign-up cannot create a second account while email registration is pending');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['pending-google@example.com']), 0, 'pending email registration remains uncreated after Google sign-up attempt');

T::group('Auth: idle and absolute session expiry');
T::fresh();
$idleUserId = make_user('idle-session@example.com', 'Idle Session Student');
$idleUser = db()->one('SELECT * FROM users WHERE id = ?', [$idleUserId]);
auth()->login($idleUser);
$idleToken = (string) session()->get('auth_token');
session()->put('last_activity', time() - (((int) config('app.session.idle_minutes', 120)) * 60) - 1);
T::eq(auth()->user(), null, 'an authenticated session expires after the configured idle timeout');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE session_token_hash = ?', [hash('sha256', $idleToken)]), 0, 'idle expiry revokes the server-side session token');
T::eq((session()->get('_flash_next')['expired'] ?? false), true, 'idle expiry queues an expired-session notice for the next request');

T::fresh();
$absoluteUserId = make_user('absolute-session@example.com', 'Absolute Session Student');
$absoluteUser = db()->one('SELECT * FROM users WHERE id = ?', [$absoluteUserId]);
auth()->login($absoluteUser);
$absoluteToken = (string) session()->get('auth_token');
session()->put('last_activity', time());
session()->put('login_at', time() - (((int) config('app.session.absolute_hours', 12)) * 3600) - 1);
T::eq(auth()->user(), null, 'an authenticated session expires after the absolute lifetime even with recent activity');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE session_token_hash = ?', [hash('sha256', $absoluteToken)]), 0, 'absolute expiry revokes the server-side session token');
