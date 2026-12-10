<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\MfaService;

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
        $uri = session()->get('mfa_totp_setup_uri');
        $secret = session()->get('mfa_totp_setup_secret');
        return $this->view('account/security', [
            'factors' => $this->service()->factors((int) $user['id']),
            'setupUri' => is_string($uri) ? $uri : null,
            'setupSecret' => is_string($secret) ? $secret : null,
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
        try {
            $setup = $this->service()->beginTotp((int) $user['id'], (string) $user['email']);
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
        $this->service()->disableTotp((int) $user['id']);
        auth()->revokeAllSessions((int) $user['id']);
        auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$user['id']]));
        AuditService::activity('auth.mfa.totp_disabled', 'user', (int) $user['id']);
        flash('success', 'Authenticator protection and its recovery codes have been removed.');
        return $this->redirect('/account/security');
    }

    public function challenge(Request $r): Response
    {
        if (!auth()->pendingMfa()) {
            return $this->redirect('/login');
        }
        page_title('Verify your sign-in');
        \App\Core\View::set('noindex', true);
        return $this->view('auth/mfa-challenge', [], 'auth');
    }

    public function verifyChallenge(Request $r): Response
    {
        if (!auth()->pendingMfa()) {
            return $this->redirect('/login');
        }
        if (!auth()->completeMfa((string) $r->post('code', ''))) {
            flash('error', 'That code is invalid, already used or expired. Try again.');
            return $this->redirect('/mfa/challenge');
        }
        $user = auth()->user();
        AuditService::activity('auth.mfa.login_verified', 'user', (int) $user['id'], [], (int) $user['id']);
        $intended = session()->get('intended');
        session()->forget('intended');
        return $this->redirect($user['role'] === 'admin'
            ? (is_string($intended) && str_starts_with($intended, '/admin') ? safe_next($intended) : '/admin')
            : safe_next(is_string($intended) ? $intended : '/dashboard'));
    }

    public function cancelChallenge(Request $r): Response
    {
        auth()->cancelPendingMfa();
        flash('info', 'Sign-in verification was cancelled.');
        return $this->redirect('/login');
    }
}
