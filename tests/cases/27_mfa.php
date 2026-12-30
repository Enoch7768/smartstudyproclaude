<?php

T::group('MFA: authenticator enrollment, recovery and login');
T::fresh();
$studentId = make_user('mfa.student@example.com', 'MFA Student');
$adminId = make_user('mfa.admin@example.com', 'MFA Admin', 'admin');
$mfa = new App\Services\MfaService(db(), session());
$totpCode = static function (string $secret): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($secret) as $char) {
        $pos = strpos($alphabet, $char);
        if ($pos === false) {
            throw new RuntimeException('Invalid test TOTP secret.');
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $key = '';
    foreach (str_split($bits, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $key .= chr(bindec($chunk));
        }
    }
    $counter = (int) floor(time() / 30);
    $hash = hash_hmac('sha1', pack('N2', 0, $counter), $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $value = ((ord($hash[$offset]) & 0x7f) << 24) | ((ord($hash[$offset + 1]) & 0xff) << 16) | ((ord($hash[$offset + 2]) & 0xff) << 8) | (ord($hash[$offset + 3]) & 0xff);
    return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
};
$setup = $mfa->beginTotp($studentId, 'mfa.student@example.com', 'MFA Student');
T::ok(str_starts_with($setup['uri'], 'otpauth://totp/'), 'authenticator setup creates a standard TOTP provisioning URI');
T::contains($setup['uri'], 'SmartStudyPro:MFA%20Student', 'authenticator provisioning uses the account display name and issuer');
T::contains($setup['uri'], 'algorithm=SHA1&digits=6&period=30', 'authenticator provisioning configures SHA-1, six digits and a 30-second period');
$qr = (new App\Services\QrCodeService())->dataUri($setup['uri']);
T::ok(str_starts_with($qr, 'data:image/svg+xml;base64,'), 'authenticator QR is generated locally as an SVG data URI');
$qrSvg = base64_decode(substr($qr, strlen('data:image/svg+xml;base64,')), true);
T::ok(is_string($qrSvg) && str_contains($qrSvg, '<svg') && str_contains($qrSvg, 'shape-rendering="crispEdges"'), 'authenticator QR is a crisp self-contained SVG without an external service');

T::ok(is_file(T::$tmp . '/storage/mfa.key'), 'authenticator encryption key is stored in private storage');
// Unix can enforce 0600 on the key file; Windows NTFS permissions are not controllable from PHP,
// so the owner-readable assertion only applies where chmod is a no-op-safe operation.
if (DIRECTORY_SEPARATOR !== '\\') {
    T::eq(fileperms(T::$tmp . '/storage/mfa.key') & 0777, 0600, 'authenticator encryption key is owner-readable only');
}
$setupCode = $totpCode($setup['secret']);
$recovery = $mfa->confirmTotp($studentId, $setupCode);
$duplicateConfirmationRejected = false;
try {
    $mfa->confirmTotp($studentId, $setupCode);
} catch (RuntimeException) {
    $duplicateConfirmationRejected = true;
}
T::ok($duplicateConfirmationRejected, 'the same authenticator setup cannot be confirmed twice');
T::eq(count($recovery), 10, 'enabling TOTP creates ten one-time recovery codes');
T::ok($mfa->enabled($studentId), 'confirmed authenticator enables MFA for a student');
T::eq($mfa->factors($studentId)['recovery_remaining'], 10, 'recovery code count is visible without exposing hashes');
T::ok(!$mfa->verify($studentId, $setupCode), 'the TOTP code used during setup cannot be replayed');
T::ok($mfa->verify($studentId, $recovery[0]), 'a valid recovery code can satisfy MFA');
T::ok(!$mfa->verify($studentId, $recovery[0]), 'a recovery code can only be used once');

db()->update('user_mfa', ['totp_last_counter' => (int) floor(time() / 30) - 1], 'user_id = ?', [$studentId]);
$student = new Client();
$student->login('mfa.student@example.com');
T::eq($student->loc(), '/mfa/challenge', 'password login stops at MFA challenge for an enrolled student');
T::ok(empty($student->store['uid']), 'password acceptance alone does not create an authenticated session');
$student->post('/mfa/challenge', ['code' => $totpCode($setup['secret'])]);
T::eq($student->loc(), '/dashboard', 'valid recovery code completes the second factor');
$student->follow();
T::eq($student->last->status, 200, 'student can access the dashboard after MFA succeeds');

$admin = new Client();
$admin->login('mfa.admin@example.com');
T::eq($admin->loc(), '/admin', 'administrator account without MFA retains the existing sign-in flow');
T::eq($admin->get('/account/security')->status, 200, 'administrator can access the shared account security page');
T::eq($student->get('/account/security')->status, 200, 'student can access the shared account security page');

T::group('MFA: Google sign-in and recovery state');
T::fresh();
$googleUserId = make_user('mfa.google@example.com', 'Google MFA');
$googleMfa = new App\Services\MfaService(db(), session());
$googleSetup = $googleMfa->beginTotp($googleUserId, 'mfa.google@example.com');
$googleRecovery = $googleMfa->confirmTotp($googleUserId, $totpCode($googleSetup['secret']));
$google = auth()->googleLogin([
    'sub' => 'google-mfa-subject',
    'email' => 'mfa.google@example.com',
    'name' => 'Google MFA',
    'email_authoritative' => true,
]);
T::ok($google['ok'] && !empty($google['mfa_required']), 'Google sign-in also requires the configured second factor');
T::ok(auth()->pendingMfa(), 'Google sign-in creates a short-lived pending MFA state');
T::ok(auth()->completeMfa($googleRecovery[0]), 'a one-time recovery code completes Google MFA');
T::ok(auth()->user() !== null, 'Google MFA completion establishes the authenticated session');

T::group('MFA: account security route access');
T::fresh();
make_user('mfa.route.student@example.com');
make_user('mfa.route.admin@example.com', 'MFA Route Admin', 'admin');
$guest = new Client();
T::eq($guest->get('/account/security')->status, 302, 'guests cannot access account security settings');
$student = new Client();
$student->login('mfa.route.student@example.com');
T::eq($student->get('/account/security')->status, 200, 'student account security settings are available');
$admin = new Client();
$admin->login('mfa.route.admin@example.com');
T::eq($admin->get('/account/security')->status, 200, 'administrator account security settings are available');

T::group('MFA: enrollment session security');
T::fresh();
$enrollingId = make_user('mfa.enroll@example.com', 'MFA Enrollment');
$enrolling = new Client();
$enrolling->login('mfa.enroll@example.com');
$otherDevice = new Client();
$otherDevice->login('mfa.enroll@example.com');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE user_id = ?', [$enrollingId]), 2, 'two authenticated devices have active server-side sessions');
$enrolling->post('/account/security/totp/start', ['current_password' => 'password123']);
$enrolling->follow();
$pendingSecret = (string) ($enrolling->store['mfa_totp_setup_secret'] ?? '');
T::ok($pendingSecret !== '', 'authenticator enrollment displays the pending secret in the account session');
$enrolling->post('/account/security/totp/confirm', ['code' => $totpCode($pendingSecret)]);
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE user_id = ?', [$enrollingId]), 1, 'enabling MFA revokes other authenticated devices');
T::eq($otherDevice->get('/dashboard')->status, 302, 'previous device must sign in again after MFA enrollment');
$enrolling->follow();
T::contains($enrolling->body(), 'Save your recovery codes', 'recovery codes are shown immediately after successful enrollment');

T::group('MFA: brute-force limits and encryption-key recovery');
T::fresh();
$limitedId = make_user('mfa.limited@example.com');
$limitedMfa = new App\Services\MfaService(db(), session());
$limitedSetup = $limitedMfa->beginTotp($limitedId, 'mfa.limited@example.com');
$limitedRecovery = $limitedMfa->confirmTotp($limitedId, $totpCode($limitedSetup['secret']));
for ($attempt = 0; $attempt < 10; $attempt++) {
    T::ok(!$limitedMfa->verify($limitedId, 'ABCDEF'), 'invalid MFA code is rejected under the per-account attempt limit');
}
T::ok(!$limitedMfa->verify($limitedId, $limitedRecovery[0]), 'ten failed attempts also block a valid recovery code during the lockout window');

T::fresh();
$keyLossId = make_user('mfa.keyloss@example.com');
$keyLossMfa = new App\Services\MfaService(db(), session());
$keyLossSetup = $keyLossMfa->beginTotp($keyLossId, 'mfa.keyloss@example.com');
$keyLossMfa->confirmTotp($keyLossId, $totpCode($keyLossSetup['secret']));
unlink(T::$tmp . '/storage/mfa.key');
$keyLossFailedClosed = false;
try {
    $keyLossMfa->verify($keyLossId, '000000');
} catch (Throwable $e) {
    $keyLossFailedClosed = str_contains($e->getMessage(), 'missing');
}
T::ok($keyLossFailedClosed, 'missing MFA encryption key fails closed instead of silently replacing the key');

T::group('MFA: recovery-code fallback for passkey management');
T::fresh();
$fallbackId = make_user('mfa.fallback@example.com', 'MFA Fallback');
$fallback = new Client();
$fallback->login('mfa.fallback@example.com');
db()->insert('user_passkeys', [
    'user_id' => $fallbackId,
    'credential_id' => 'test-credential',
    'public_key_cose' => 'test-public-key',
    'sign_count' => 0,
    'transports_json' => '[]',
    'name' => 'Test passkey',
    'created_at' => App\Support\Clock::nowUtc(),
]);
$fallbackCodes = (new App\Services\MfaService(db(), session()))->generateRecoveryCodes($fallbackId);
$fallback->post('/account/security/totp/start', ['current_password' => 'password123', 'mfa_code' => $fallbackCodes[0]]);
$fallback->follow();
T::ok(!empty($fallback->store['mfa_totp_setup_secret']), 'an unused recovery code can authorize adding TOTP to a passkey-only account');
$fallback->post('/account/security/passkeys/1/remove', [
    'current_password' => 'password123',
    'code' => $fallbackCodes[1],
    'confirm_disable_mfa' => '1',
]);
T::eq((int) db()->value('SELECT COUNT(*) FROM user_passkeys WHERE user_id = ?', [$fallbackId]), 0, 'a recovery code can authorize removal of the final passkey');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_mfa_recovery_codes WHERE user_id = ?', [$fallbackId]), 0, 'recovery codes are cleared when the final MFA factor is removed');

T::group('MFA: password reset invalidates an in-flight second-factor challenge');
T::fresh();
$resetMfaUserId = make_user('mfa.reset-pending@example.com', 'Reset Pending MFA');
$resetMfa = new App\Services\MfaService(db(), session());
$resetMfaSetup = $resetMfa->beginTotp($resetMfaUserId, 'mfa.reset-pending@example.com');
$resetMfaCodes = $resetMfa->confirmTotp($resetMfaUserId, $totpCode($resetMfaSetup['secret']));
$pendingLogin = auth()->attempt('mfa.reset-pending@example.com', 'password123', '10.8.8.8');
T::eq($pendingLogin['reason'] ?? null, 'mfa_required', 'correct password starts a second-factor challenge');
T::ok(auth()->pendingMfa(), 'the MFA challenge is valid before a password reset');
$resetToken = auth()->requestPasswordReset('mfa.reset-pending@example.com');
T::ok(is_string($resetToken) && $resetToken !== '', 'password reset issues a valid reset token');
T::ok(auth()->resetPassword($resetToken, 'changed-password-123'), 'password reset changes the account password');
T::ok(!auth()->pendingMfa(), 'password reset invalidates the previously issued MFA challenge');
T::ok(!auth()->completeMfa($resetMfaCodes[0]), 'an old MFA challenge cannot be completed after password reset');
$newPasswordLogin = auth()->attempt('mfa.reset-pending@example.com', 'changed-password-123', '10.8.8.8');
T::eq($newPasswordLogin['reason'] ?? null, 'mfa_required', 'the new password still requires the enrolled second factor');
$plainAccountId = make_user('mfa.switch-plain@example.com', 'Plain Account');
$plainAccount = db()->one('SELECT * FROM users WHERE id = ?', [$plainAccountId]);
auth()->login($plainAccount);
T::ok(!auth()->pendingMfa(), 'signing in to another account clears a stale MFA challenge from the previous account');
T::eq((int) auth()->user()['id'], $plainAccountId, 'the newly authenticated account remains the active session');

T::group('MFA: authenticated device session management');
T::fresh();
$sessionUserId = make_user('mfa.sessions@example.com', 'Session Owner');
$primaryDevice = new Client();
$primaryDevice->login('mfa.sessions@example.com');
$secondaryDevice = new Client();
$secondaryDevice->login('mfa.sessions@example.com');
$secondaryTokenHash = hash('sha256', (string) $secondaryDevice->store['auth_token']);
$secondarySessionId = (int) db()->value('SELECT id FROM user_sessions WHERE session_token_hash = ?', [$secondaryTokenHash]);
$primaryTokenHash = hash('sha256', (string) $primaryDevice->store['auth_token']);
$primarySessionId = (int) db()->value('SELECT id FROM user_sessions WHERE session_token_hash = ?', [$primaryTokenHash]);
T::ok($secondarySessionId > 0 && $primarySessionId > 0, 'two devices have independently tracked server-side sessions');
$securityPage = $primaryDevice->get('/account/security');
T::contains($securityPage->body, 'Active sessions', 'account security lists active signed-in devices');
T::contains($securityPage->body, 'Current session', 'the active browser is clearly identified');
$primaryDevice->post('/account/security/sessions/' . $secondarySessionId . '/revoke', ['current_password' => 'incorrect-password']);
T::ok((bool) db()->value('SELECT 1 FROM user_sessions WHERE id = ?', [$secondarySessionId]), 'incorrect password cannot revoke another device session');
$primaryDevice->post('/account/security/sessions/' . $primarySessionId . '/revoke', ['current_password' => 'password123']);
T::ok((bool) db()->value('SELECT 1 FROM user_sessions WHERE id = ?', [$primarySessionId]), 'the current session cannot be revoked through another-device controls');
$primaryDevice->post('/account/security/sessions/' . $secondarySessionId . '/revoke', ['current_password' => 'password123']);
T::ok(!db()->value('SELECT 1 FROM user_sessions WHERE id = ?', [$secondarySessionId]), 'a verified account owner can revoke one other device');
T::ok((bool) db()->value('SELECT 1 FROM user_sessions WHERE id = ?', [$primarySessionId]), 'revoking another device preserves the current session');
T::eq($secondaryDevice->get('/dashboard')->status, 302, 'a revoked device is denied on its next request');
$thirdDevice = new Client();
$thirdDevice->login('mfa.sessions@example.com');
$primaryDevice->post('/account/security/sessions/revoke-others', ['current_password' => 'password123']);
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE user_id = ?', [$sessionUserId]), 1, 'signing out all other devices preserves exactly the current session');

T::group('MFA: changing a password requires a second factor');
T::fresh();
$passwordMfaUserId = make_user('mfa.password-change@example.com', 'Password Change MFA');
$passwordMfa = new App\Services\MfaService(db(), session());
$passwordMfaSetup = $passwordMfa->beginTotp($passwordMfaUserId, 'mfa.password-change@example.com');
$passwordMfaCodes = $passwordMfa->confirmTotp($passwordMfaUserId, $totpCode($passwordMfaSetup['secret']));
$primaryPasswordDevice = new Client();
$primaryPasswordDevice->login('mfa.password-change@example.com');
$primaryPasswordDevice->post('/mfa/challenge', ['code' => $passwordMfaCodes[0]]);
$secondaryPasswordDevice = new Client();
$secondaryPasswordDevice->login('mfa.password-change@example.com');
$secondaryPasswordDevice->post('/mfa/challenge', ['code' => $passwordMfaCodes[1]]);
$primaryPasswordDevice->post('/dashboard/account/password', [
    'current_password' => 'password123',
    'password' => 'stronger-password-456',
    'password_confirmation' => 'stronger-password-456',
]);
T::ok(password_verify('password123', (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$passwordMfaUserId])), 'password change is blocked when enrolled MFA is omitted');
$primaryPasswordDevice->post('/dashboard/account/password', [
    'current_password' => 'password123',
    'code' => $passwordMfaCodes[2],
    'password' => 'stronger-password-456',
    'password_confirmation' => 'stronger-password-456',
]);
T::ok(password_verify('stronger-password-456', (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$passwordMfaUserId])), 'valid one-time recovery code authorizes a password change');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE user_id = ?', [$passwordMfaUserId]), 1, 'password change revokes other devices and preserves a fresh current session');
T::eq($secondaryPasswordDevice->get('/dashboard')->status, 302, 'other devices are signed out after password change');

T::group('Security: atomic multi-key rate limiting');
T::fresh();
$atomicLimiter = new App\Core\RateLimiter(db());
$accountLimitKey = 'test:atomic:account';
$ipLimitKey = 'test:atomic:ip';
for ($attempt = 1; $attempt <= 3; $attempt++) {
    T::ok($atomicLimiter->hitWithinLimits([$accountLimitKey => 5, $ipLimitKey => 3], 600), 'attempt within every configured rate limit is recorded');
}
T::ok(!$atomicLimiter->hitWithinLimits([$accountLimitKey => 5, $ipLimitKey => 3], 600), 'an exhausted IP limit rejects the next attempt atomically');
T::eq($atomicLimiter->count($accountLimitKey, 600), 3, 'rejected multi-key attempt does not increment the account counter');
T::eq($atomicLimiter->count($ipLimitKey, 600), 3, 'rejected multi-key attempt does not increment the exhausted IP counter');
T::ok($atomicLimiter->hitWithinLimits([$accountLimitKey => 5, $ipLimitKey => 4], 600), 'a permitted attempt increments all applicable counters together');
T::eq($atomicLimiter->count($accountLimitKey, 600), 4, 'account counter advances with the permitted attempt');
T::eq($atomicLimiter->count($ipLimitKey, 600), 4, 'IP counter advances with the permitted attempt');
