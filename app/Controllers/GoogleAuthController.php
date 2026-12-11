<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Integrations\GoogleOAuth;
use App\Services\AuditService;
use App\Services\CartService;
use App\Services\PolicyAcceptanceService;
use Throwable;

final class GoogleAuthController extends Controller
{
    public function consent(Request $r): Response
    {
        if ($r->post('terms') !== '1') {
            flash('error', 'Please accept the Terms and acknowledge the Privacy Policy to continue with Google.');
            return $this->redirect('/register');
        }
        session()->put('google_policy_acceptance', true);
        return $this->redirect('/auth/google');
    }

    public function start(Request $r): Response
    {
        if (auth()->user()) {
            return $this->redirect(auth()->isAdmin() ? '/admin' : '/dashboard');
        }
        $google = new GoogleOAuth();
        if (!$google->configured()) {
            session()->forget('google_policy_acceptance');
            flash('error', 'Google sign-in is not available yet. You can still use your email and password.');
            return $this->redirect('/login');
        }
        $state = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        session()->put('google_oauth_state', $state);
        session()->put('google_oauth_nonce', $nonce);
        session()->put('google_oauth_verifier', $verifier);
        session()->put('google_oauth_started_at', time());
        return $this->redirect($google->authorizationUrl($state, $nonce, $challenge));
    }

    public function callback(Request $r): Response
    {
        $state = (string) $r->query('state', '');
        $expectedState = session()->get('google_oauth_state');
        $nonce = session()->get('google_oauth_nonce');
        $verifier = session()->get('google_oauth_verifier');
        $startedAt = (int) session()->get('google_oauth_started_at', 0);
        session()->forget('google_oauth_state');
        session()->forget('google_oauth_nonce');
        session()->forget('google_oauth_verifier');
        session()->forget('google_oauth_started_at');
        if (!is_string($expectedState) || !is_string($nonce) || !is_string($verifier) || $startedAt < time() - 600 || $state === '' || !hash_equals($expectedState, $state)
            || $r->query('error')) {
            session()->forget('google_policy_acceptance');
            flash('error', 'Google sign-in was cancelled or could not be verified. Please try again.');
            return $this->redirect('/login');
        }
        try {
            $claims = (new GoogleOAuth())->exchange((string) $r->query('code', ''), $nonce, $verifier);
            $policyAccepted = session()->get('google_policy_acceptance') === true;
            $result = auth()->googleLogin($claims, $policyAccepted);
            if (!$result['ok']) {
                session()->forget('google_policy_acceptance');
                if ($result['reason'] === 'email_unverified') {
                    flash('error', 'Google could not confirm that this email address is verified. Please use a verified Google account or register with email and password.');
                    return $this->redirect('/register');
                }
                if ($result['reason'] === 'pending_registration') {
                    flash('error', 'A registration is already waiting for email verification at this address. Verify that email first, or request a fresh verification link.');
                    return $this->redirect('/verify-email');
                }
                if ($result['reason'] === 'policy_required') {
                    flash('error', 'Please review and accept the Terms and acknowledge the Privacy Policy before creating a SmartStudyPro account with Google.');
                    return $this->redirect('/register');
                }
                flash('error', $result['reason'] === 'email_conflict'
                    ? 'This email already has an account. Sign in with your existing method first; we have not linked accounts automatically.'
                    : 'This account cannot sign in right now. Please contact support if you need help.');
                return $this->redirect('/login');
            }
            if ($policyAccepted) {
                PolicyAcceptanceService::recordForUser((int) $result['user']['id'], 'google_registration');
                session()->forget('google_policy_acceptance');
            }
            if (!$result['verified']) {
                flash('success', 'Your account is nearly ready. Check your inbox for a SmartStudyPro verification link.');
                return $this->redirect('/verify-email');
            }
            if (!empty($result['mfa_required'])) {
                flash('info', 'Enter your second factor to finish signing in.');
                return $this->redirect('/mfa/challenge');
            }
            $guestKey = session()->get('cart_key');
            (new CartService())->mergeGuestCart(is_string($guestKey) ? $guestKey : null, (int) $result['user']['id']);
            AuditService::activity('auth.google_login', 'user', (int) $result['user']['id'], [], (int) $result['user']['id']);
            $intended = session()->get('intended');
            session()->forget('intended');
            if ($result['user']['role'] === 'admin') {
                return $this->redirect(is_string($intended) && str_starts_with($intended, '/admin') ? safe_next($intended) : '/admin');
            }
            return $this->redirect(safe_next(is_string($intended) ? $intended : '/dashboard'));
        } catch (Throwable $e) {
            \App\Core\Logger::warning('auth.google_failed', 'Google sign-in could not be completed', ['error' => $e->getMessage()]);
            flash('error', 'Google sign-in could not be completed. Please try again or use your email and password.');
            return $this->redirect('/login');
        }
    }
}
