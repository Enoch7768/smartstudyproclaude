<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\CartService;
use App\Services\MfaService;
use App\Services\WebAuthnService;

final class MfaController extends Controller
{
    private function service(): MfaService
    {
        return new MfaService(db(), session());
    }

    public function security(Request $r): Response
    {
        $user = $this->user();
        page_title('Account security');
        \App\Core\View::set('scripts', ['js/mfa.js']);
        $uri = session()->get('mfa_totp_setup_uri');
        $secret = session()->get('mfa_totp_setup_secret');
        $setupQr = null;
        if (is_string($uri) && $uri !== '') {
            $setupQr = (new \App\Services\QrCodeService())->dataUri($uri);
        }
        return $this->view('account/security', [
            'factors' => $this->service()->factors((int) $user['id']),
            'sessions' => auth()->activeSessions((int) $user['id']),
            'setupUri' => is_string($uri) ? $uri : null,
            'setupSecret' => is_string($secret) ? $secret : null,
            'setupQr' => $setupQr,
        ], $user['role'] === 'admin' ? 'admin' : 'student');
    }

    public function startTotp(Request $r): Response
    {
        $user = $this->user();
        $password = (string) $r->post('current_password', '');
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if ($password === '' || !password_verify($password, $hash)) {
            flash('error', 'Enter your current password to set up an authenticator.');
            return $this->redirect('/account/security');
        }
        $factors = $this->service()->factors((int) $user['id']);
        if (!$factors['totp'] && count($factors['passkeys']) > 0
            && (int) session()->get('passkey_reauth_at', 0) < time() - 300
            && !$this->service()->verify((int) $user['id'], (string) $r->post('mfa_code', ''))) {
            flash('error', 'Verify an existing passkey or enter an unused recovery code before adding an authenticator method.');
            return $this->redirect('/account/security');
        }
        session()->forget('passkey_reauth_at');
        try {
            $setup = $this->service()->beginTotp((int) $user['id'], (string) $user['email'], (string) ($user['name'] ?? ''));
            session()->put('mfa_totp_setup_uri', $setup['uri']);
            session()->put('mfa_totp_setup_secret', $setup['secret']);
            AuditService::activity('auth.mfa.totp_setup_started', 'user', (int) $user['id']);
            flash('info', 'Add this account to your authenticator app, then enter its current six-digit code.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/account/security');
    }

    public function confirmTotp(Request $r): Response
    {
        $user = $this->user();
        try {
            $codes = $this->service()->confirmTotp((int) $user['id'], (string) $r->post('code', ''));
            session()->forget('mfa_totp_setup_uri');
            session()->forget('mfa_totp_setup_secret');
            session()->put('mfa_recovery_codes_once', $codes);
            auth()->revokeAllSessions((int) $user['id']);
            auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$user['id']]));
            AuditService::activity('auth.mfa.totp_enabled', 'user', (int) $user['id']);
            flash('success', 'Authenticator protection is enabled. Save your recovery codes now.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/account/security');
    }

    public function disableTotp(Request $r): Response
    {
        $user = $this->user();
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify((string) $r->post('current_password', ''), $hash)
            || !$this->service()->verify((int) $user['id'], (string) $r->post('code', ''))) {
            flash('error', 'Your password and a valid authenticator or unused recovery code are required.');
            return $this->redirect('/account/security');
        }
        $hasPasskeys = count($this->service()->factors((int) $user['id'])['passkeys']) > 0;
        $this->service()->disableTotp((int) $user['id']);
        if ($hasPasskeys) {
            session()->put('mfa_recovery_codes_once', $this->service()->generateRecoveryCodes((int) $user['id']));
        }
        auth()->revokeAllSessions((int) $user['id']);
        auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$user['id']]));
        AuditService::activity('auth.mfa.totp_disabled', 'user', (int) $user['id']);
        flash('success', 'Authenticator protection and its recovery codes have been removed.');
        return $this->redirect('/account/security');
    }

    private function authorizeSessionChange(array $user, array $payload): bool
    {
        $userId = (int) $user['id'];
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        if (!password_verify((string) ($payload['current_password'] ?? ''), $hash)) {
            return false;
        }
        $factors = $this->service()->factors($userId);
        if (!$factors['totp'] && count($factors['passkeys']) === 0) {
            return true;
        }
        if (!$factors['totp'] && (int) session()->get('passkey_reauth_at', 0) >= time() - 300) {
            session()->forget('passkey_reauth_at');
            return true;
        }
        return $this->service()->verify($userId, (string) ($payload['code'] ?? ''));
    }

    public function revokeSession(Request $r, string $id): Response
    {
        $user = $this->user();
        if (!$this->authorizeSessionChange($user, $r->post)) {
            flash('error', 'Your current password and an additional verification factor are required to revoke a session.');
            return $this->redirect('/account/security');
        }
        if (!auth()->revokeSession((int) $user['id'], (int) $id)) {
            flash('error', 'That session could not be revoked. The current session cannot be removed here.');
            return $this->redirect('/account/security');
        }
        AuditService::activity('auth.session.revoked', 'user', (int) $user['id'], ['session_id' => (int) $id]);
        flash('success', 'The selected session has been signed out.');
        return $this->redirect('/account/security');
    }

    public function revokeOtherSessions(Request $r): Response
    {
        $user = $this->user();
        if (!$this->authorizeSessionChange($user, $r->post)) {
            flash('error', 'Your current password and an additional verification factor are required to revoke other sessions.');
            return $this->redirect('/account/security');
        }
        $count = auth()->revokeOtherSessions((int) $user['id']);
        AuditService::activity('auth.sessions.revoked_others', 'user', (int) $user['id'], ['count' => $count]);
        flash('success', $count > 0 ? $count . ' other session(s) have been signed out.' : 'There are no other active sessions.');
        return $this->redirect('/account/security');
    }

    public function challenge(Request $r): Response
    {
        if (!auth()->pendingMfa()) {
            return $this->redirect('/login');
        }
        page_title('Verify your sign-in');
        \App\Core\View::set('noindex', true);
        \App\Core\View::set('scripts', ['js/mfa.js']);
        $userId = (int) session()->get('mfa_pending_user');
        $factors = $this->service()->factors($userId);
        return $this->view('auth/mfa-challenge', ['hasPasskeys' => count($factors['passkeys']) > 0], 'auth');
    }

    public function verifyChallenge(Request $r): Response
    {
        if (!auth()->pendingMfa()) {
            return $this->redirect('/login');
        }
        $provider = (string) session()->get('mfa_pending_provider', 'password');
        if (!auth()->completeMfa((string) $r->post('code', ''))) {
            flash('error', 'That code is invalid, already used or expired. Try again.');
            return $this->redirect('/mfa/challenge');
        }
        $user = auth()->user();
        (new CartService())->mergeGuestCart(is_string(session()->get('cart_key')) ? session()->get('cart_key') : null, (int) $user['id']);
        AuditService::activity($provider === 'google' ? 'auth.google_login' : 'auth.login', 'user', (int) $user['id'], ['mfa' => true], (int) $user['id']);
        AuditService::activity('auth.mfa.login_verified', 'user', (int) $user['id'], [], (int) $user['id']);
        $intended = session()->get('intended');
        session()->forget('intended');
        return $this->redirect($user['role'] === 'admin'
            ? (is_string($intended) && str_starts_with($intended, '/admin') ? safe_next($intended) : '/admin')
            : safe_next(is_string($intended) ? $intended : '/dashboard'));
    }

    public function passkeyReauthOptions(Request $r): Response
    {
        $user = $this->user();
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify((string) ($r->json()['current_password'] ?? ''), $hash)) {
            return $this->json(['ok' => false, 'message' => 'Your current password is required.'], 422);
        }
        try {
            return $this->json(['ok' => true, 'options' => (new WebAuthnService(db(), session()))->assertionOptions((int) $user['id'], 'reauth')]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function verifyPasskeyReauth(Request $r): Response
    {
        $user = $this->user();
        if (strlen($r->body()) > 65536) {
            return $this->json(['ok' => false, 'message' => 'The passkey response is too large.'], 413);
        }
        try {
            if (!(new WebAuthnService(db(), session()))->finishAssertion((int) $user['id'], $r->json()['credential'] ?? [], 'reauth')) {
                return $this->json(['ok' => false, 'message' => 'The existing passkey could not be verified.'], 422);
            }
            session()->put('passkey_reauth_at', time());
            return $this->json(['ok' => true]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function passkeyRegistrationOptions(Request $r): Response
    {
        $user = $this->user();
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        $payload = $r->json();
        if (!password_verify((string) ($payload['current_password'] ?? ''), $hash)) {
            return $this->json(['ok' => false, 'message' => 'Your current password is required.'], 422);
        }
        $factors = $this->service()->factors((int) $user['id']);
        if ($factors['totp'] && !$this->service()->verify((int) $user['id'], (string) ($payload['mfa_code'] ?? ''))) {
            return $this->json(['ok' => false, 'message' => 'Verify your authenticator or recovery code before adding another passkey.'], 422);
        }
        if (!$factors['totp'] && count($factors['passkeys']) > 0
            && (int) session()->get('passkey_reauth_at', 0) < time() - 300
            && !$this->service()->verify((int) $user['id'], (string) ($payload['mfa_code'] ?? ''))) {
            return $this->json(['ok' => false, 'message' => 'Verify an existing passkey or enter an unused recovery code before adding another one.'], 403);
        }
        session()->forget('passkey_reauth_at');
        try {
            return $this->json(['ok' => true, 'options' => (new WebAuthnService(db(), session()))->registrationOptions((int) $user['id'])]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function finishPasskeyRegistration(Request $r): Response
    {
        $user = $this->user();
        if (strlen($r->body()) > 65536) {
            return $this->json(['ok' => false, 'message' => 'The passkey response is too large.'], 413);
        }
        $payload = $r->json();
        try {
            $codes = db()->transaction(function () use ($user, $payload): array {
                (new WebAuthnService(db(), session()))->finishRegistration((int) $user['id'], $payload['credential'] ?? [], (string) ($payload['name'] ?? 'Passkey'));
                if ($this->service()->factors((int) $user['id'])['recovery_remaining'] === 0) {
                    return $this->service()->generateRecoveryCodes((int) $user['id']);
                }
                return [];
            });
            session()->forget('passkey_reauth_at');
            if ($codes) {
                session()->put('mfa_recovery_codes_once', $codes);
            }
            auth()->revokeAllSessions((int) $user['id']);
            auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$user['id']]));
            AuditService::activity('auth.mfa.passkey_added', 'user', (int) $user['id']);
            return $this->json(['ok' => true, 'recovery_codes' => $codes, 'message' => 'Passkey added to your account.']);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function removePasskey(Request $r, string $id): Response
    {
        $user = $this->user();
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify((string) $r->post('current_password', ''), $hash)) {
            flash('error', 'Enter your current password to remove a passkey.');
            return $this->redirect('/account/security');
        }
        $factors = $this->service()->factors((int) $user['id']);
        if ($factors['totp'] && !$this->service()->verify((int) $user['id'], (string) $r->post('code', ''))) {
            flash('error', 'A valid authenticator or unused recovery code is required to remove a passkey.');
            return $this->redirect('/account/security');
        }
        if (!$factors['totp'] && (int) session()->get('passkey_reauth_at', 0) < time() - 300
            && !$this->service()->verify((int) $user['id'], (string) $r->post('code', ''))) {
            flash('error', 'Verify an existing passkey or enter an unused recovery code before removing a passkey.');
            return $this->redirect('/account/security');
        }
        session()->forget('passkey_reauth_at');
        if (!$factors['totp'] && count($factors['passkeys']) === 1 && $r->post('confirm_disable_mfa') !== '1') {
            flash('error', 'Confirm that you want to remove your final passkey and turn off MFA.');
            return $this->redirect('/account/security');
        }
        if (!(new WebAuthnService(db(), session()))->remove((int) $user['id'], (int) $id)) {
            flash('error', 'That passkey could not be found.');
        } else {
            if (!$this->service()->enabled((int) $user['id'])) {
                db()->run('DELETE FROM user_mfa WHERE user_id = ? AND totp_confirmed_at IS NULL', [$user['id']]);
                db()->run('DELETE FROM user_mfa_recovery_codes WHERE user_id = ?', [$user['id']]);
                auth()->revokeAllSessions((int) $user['id']);
                auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$user['id']]));
            }
            AuditService::activity('auth.mfa.passkey_removed', 'user', (int) $user['id']);
            flash('success', 'Passkey removed.');
        }
        return $this->redirect('/account/security');
    }

    public function passkeyLoginOptions(Request $r): Response
    {
        if (!auth()->pendingMfa()) {
            return $this->json(['ok' => false, 'message' => 'The sign-in challenge has expired.'], 401);
        }
        try {
            $userId = (int) session()->get('mfa_pending_user');
            return $this->json(['ok' => true, 'options' => (new WebAuthnService(db(), session()))->assertionOptions($userId)]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function verifyPasskeyLogin(Request $r): Response
    {
        if (strlen($r->body()) > 65536) {
            return $this->json(['ok' => false, 'message' => 'The passkey response is too large.'], 413);
        }
        if (!auth()->pendingMfa()) {
            return $this->json(['ok' => false, 'message' => 'The sign-in challenge has expired.'], 401);
        }
        $userId = (int) session()->get('mfa_pending_user');
        $provider = (string) session()->get('mfa_pending_provider', 'password');
        try {
            if (!(new WebAuthnService(db(), session()))->finishAssertion($userId, $r->json()['credential'] ?? [])) {
                return $this->json(['ok' => false, 'message' => 'The passkey could not be verified. Try again or use an authenticator code.'], 422);
            }
            $user = db()->one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$userId]);
            if (!$user) {
                auth()->cancelPendingMfa();
                return $this->json(['ok' => false, 'message' => 'This account is no longer active.'], 403);
            }
            auth()->cancelPendingMfa();
            auth()->login($user);
            (new CartService())->mergeGuestCart(is_string(session()->get('cart_key')) ? session()->get('cart_key') : null, $userId);
            AuditService::activity($provider === 'google' ? 'auth.google_login' : 'auth.login', 'user', $userId, ['mfa' => true, 'passkey' => true], $userId);
            AuditService::activity('auth.mfa.passkey_login', 'user', $userId, [], $userId);
            $intended = session()->get('intended');
            session()->forget('intended');
            $target = $user['role'] === 'admin'
                ? (is_string($intended) && str_starts_with($intended, '/admin') ? safe_next($intended) : '/admin')
                : safe_next(is_string($intended) ? $intended : '/dashboard');
            return $this->json(['ok' => true, 'redirect' => $target]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cancelChallenge(Request $r): Response
    {
        auth()->cancelPendingMfa();
        flash('info', 'Sign-in verification was cancelled.');
        return $this->redirect('/login');
    }
}
