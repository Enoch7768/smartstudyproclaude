<?php

T::group('Auth: registration, login, throttling, reset');
T::fresh();
$c = new Client();
$c->csrf();
$c->post('/register', ['name' => 'Amina K', 'email' => 'amina@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1']);
T::eq($c->loc(), '/verify-email', 'registration directs the student to email verification');
T::ok(empty($c->store['uid']), 'registration does not create an authenticated session before verification');
$u = db()->one('SELECT * FROM users WHERE email = ?', ['amina@example.com']);
T::eq($u['role'], 'student', 'registered users are always students');
T::eq($u['status'], 'pending_verification', 'new accounts remain pending until email verification');
T::eq($u['email_verified_at'], null, 'new accounts have no verified timestamp before confirmation');
T::ok(str_starts_with($u['password_hash'], '$2y

$c2 = new Client();
$c2->csrf();
$c2->post('/register', ['name' => 'Dup', 'email' => 'AMINA@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1']);
$c2->follow();
T::contains($c2->body(), 'already exists', 'duplicate email (case-insensitive) is rejected');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 1, 'no duplicate user row created');

$c3 = new Client();
$c3->csrf();
$c3->post('/register', ['name' => 'Role Hack', 'email' => 'hack@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1', 'role' => 'admin']);
T::eq(db()->value('SELECT role FROM users WHERE email = ?', ['hack@example.com']), 'student', 'role field in registration is ignored (no privilege escalation)');
$c4 = new Client();
$c4->csrf();
$c4->post('/register', ['name' => 'Weak', 'email' => 'weak@example.com', 'password' => 'short', 'password_confirmation' => 'short', 'terms' => '1']);
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['weak@example.com']), 0, 'short passwords are rejected');

$sid = $c->store['_csrf'];
$oldHash = hash('sha256', $c->store['auth_token']);
$c->post('/logout');
T::ok(empty($c->store['uid']), 'logout clears the session identity');
T::ok($c->store['_csrf'] !== $sid, 'CSRF token rotates on logout');
T::ok(!db()->value('SELECT 1 FROM user_sessions WHERE session_token_hash = ?', [$oldHash]), 'server-side session row is removed on logout');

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
$throttledLogin = $c->login('amina@example.com', 'secret-pass-1');
T::eq($throttledLogin->status, 429, 'throttled sign-in attempts return HTTP 429');
$c->follow();
T::contains($c->body(), 'Too many sign-in attempts', 'account is locked after repeated failures even with the right password');
$c = new Client();
$c->ip = '10.9.9.9';
$c->login('hack@example.com', 'secret-pass-1');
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
), 'password is stored as bcrypt');
T::lacks(json_encode($u), 'secret-pass-1', 'plain password is not stored');
$verificationFiles = glob(T::$tmp . '/storage/mail/*.txt') ?: [];
T::eq(count($verificationFiles), 1, 'registration sends a verification email');
preg_match('#/verify-email/([a-f0-9]{64})#', (string) file_get_contents($verificationFiles[0]), $verificationMatch);
$firstVerificationToken = $verificationMatch[1] ?? '';
T::ok($firstVerificationToken !== '', 'verification email contains a 256-bit token');
T::ok(!db()->value('SELECT 1 FROM email_verification_tokens WHERE token_hash = ?', [$firstVerificationToken]), 'raw verification token is never stored');
$pendingLogin = $c->login('amina@example.com', 'secret-pass-1');
T::eq($pendingLogin->status, 302, 'unverified accounts cannot sign in');
$c->follow();
T::contains($c->body(), 'verify your email address', 'unverified sign-in explains the required verification step');
$c->post('/verify-email/resend', ['email' => 'amina@example.com']);
$verificationFiles = glob(T::$tmp . '/storage/mail/*.txt') ?: [];
T::eq(count($verificationFiles), 2, 'a pending account can request a replacement verification email');
$verificationTokens = [];
foreach ($verificationFiles as $verificationFile) {
    if (preg_match('#/verify-email/([a-f0-9]{64})#', (string) file_get_contents($verificationFile), $match)) {
        $verificationTokens[] = $match[1];
    }
}
T::eq(count($verificationTokens), 2, 'both verification emails contain a token');
T::ok((bool) db()->value('SELECT verified_at FROM email_verification_tokens WHERE token_hash = ?', [hash('sha256', $firstVerificationToken)]), 'resending invalidates the previous verification token');
$c->post('/verify-email/resend', ['email' => 'unknown@example.com']);
T::contains($c->flashText(), 'If that address needs verification', 'verification resend does not disclose whether an email exists');
T::eq(count(glob(T::$tmp . '/storage/mail/*.txt') ?: []), 2, 'unknown email resend does not send a message');
$activeVerification = db()->one('SELECT token_hash FROM email_verification_tokens WHERE user_id = ? AND verified_at IS NULL ORDER BY id DESC LIMIT 1', [$u['id']]);
$verificationToken = '';
foreach ($verificationTokens as $candidateToken) {
    if (hash('sha256', $candidateToken) === ($activeVerification['token_hash'] ?? null)) {
        $verificationToken = $candidateToken;
        break;
    }
}
T::ok($verificationToken !== '', 'the resend flow leaves exactly one active token');
$verificationResponse = $c->get('/verify-email/' . $verificationToken);
T::eq($verificationResponse->status, 302, 'a valid verification link redirects after activation');
T::eq($c->loc(), '/login', 'verified students are sent to sign in');
$u = db()->one('SELECT * FROM users WHERE email = ?', ['amina@example.com']);
T::eq($u['status'], 'active', 'email verification activates the account');
T::ok(!empty($u['email_verified_at']), 'email verification records its timestamp');
$c->login('amina@example.com', 'secret-pass-1');
$c->follow();
T::eq($c->get('/dashboard')->status, 200, 'verified student can open dashboard');
T::contains($c->body(), 'Amina', 'dashboard greets by first name');

$c2 = new Client();
$c2->csrf();
$c2->post('/register', ['name' => 'Dup', 'email' => 'AMINA@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1']);
$c2->follow();
T::contains($c2->body(), 'already exists', 'duplicate email (case-insensitive) is rejected');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['amina@example.com']), 1, 'no duplicate user row created');

$c3 = new Client();
$c3->csrf();
$c3->post('/register', ['name' => 'Role Hack', 'email' => 'hack@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'terms' => '1', 'role' => 'admin']);
T::eq(db()->value('SELECT role FROM users WHERE email = ?', ['hack@example.com']), 'student', 'role field in registration is ignored (no privilege escalation)');
$c4 = new Client();
$c4->csrf();
$c4->post('/register', ['name' => 'Weak', 'email' => 'weak@example.com', 'password' => 'short', 'password_confirmation' => 'short', 'terms' => '1']);
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['weak@example.com']), 0, 'short passwords are rejected');

$sid = $c->store['_csrf'];
$oldHash = hash('sha256', $c->store['auth_token']);
$c->post('/logout');
T::ok(empty($c->store['uid']), 'logout clears the session identity');
T::ok($c->store['_csrf'] !== $sid, 'CSRF token rotates on logout');
T::ok(!db()->value('SELECT 1 FROM user_sessions WHERE session_token_hash = ?', [$oldHash]), 'server-side session row is removed on logout');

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
$throttledLogin = $c->login('amina@example.com', 'secret-pass-1');
T::eq($throttledLogin->status, 429, 'throttled sign-in attempts return HTTP 429');
$c->follow();
T::contains($c->body(), 'Too many sign-in attempts', 'account is locked after repeated failures even with the right password');
$c = new Client();
$c->ip = '10.9.9.9';
$c->login('hack@example.com', 'secret-pass-1');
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
