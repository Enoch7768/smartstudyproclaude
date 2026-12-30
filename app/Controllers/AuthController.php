<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\CartService;

final class AuthController extends Controller
{
    public function showLogin(Request $r): Response
    {
        if (auth()->user()) {
            return $this->redirect(auth()->isAdmin() ? '/admin' : '/dashboard');
        }
        page_title('Sign in');
        \App\Core\View::set('noindex', true);
        return $this->view('auth/login', ['expired' => session()->flashed('expired', false)], 'auth');
    }

    public function login(Request $r): Response
    {
        if (auth()->user()) {
            return $this->redirect(auth()->isAdmin() ? '/admin' : '/dashboard');
        }
        $v = Validator::make($r->post, ['email' => 'required|email', 'password' => 'required']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/login');
        }
        $guestKey = session()->get('cart_key');
        $res = auth()->attempt($v->data()['email'], (string) $r->post('password'), $r->ip());
        if (!$res['ok']) {
            if ($res['reason'] === 'mfa_required') {
                return $this->redirect('/mfa/challenge');
            }
            $msg = match ($res['reason']) {
                'throttled' => 'Too many sign-in attempts. Try again in ' . max(1, (int) ceil(($res['retry_after'] ?? 60) / 60)) . ' minutes.',
                'inactive' => 'This account is not active. Please contact support.',
                'unverified' => 'Please verify your email address before signing in. Check your inbox or request a new link.',
                default => 'The email or password is incorrect.',
            };
            $status = $res['reason'] === 'throttled' ? 429 : 302;
            $resp = $this->fail(['email' => $msg], ['email' => $r->post('email')], '/login');
            $resp->status = $status;
            return $resp;
        }
        (new CartService())->mergeGuestCart(is_string($guestKey) ? $guestKey : null, (int) $res['user']['id']);
        AuditService::activity('auth.login', 'user', (int) $res['user']['id'], [], (int) $res['user']['id']);
        $intended = session()->get('intended');
        session()->forget('intended');
        if ($res['user']['role'] === 'admin') {
            return $this->redirect(is_string($intended) && str_starts_with($intended, '/admin') ? safe_next($intended) : '/admin');
        }
        return $this->redirect(safe_next(is_string($intended) ? $intended : '/dashboard'));
    }

    public function logout(Request $r): Response
    {
        auth()->logout();
        flash('success', 'You have been signed out.');
        return $this->redirect('/');
    }

    public function showRegister(Request $r): Response
    {
        if (auth()->user()) {
            return $this->redirect('/dashboard');
        }
        page_title('Create your account');
        return $this->view('auth/register', [], 'auth');
    }

    public function register(Request $r): Response
    {
        $v = Validator::make($r->post, [
            'name' => 'required|min:2|max:100',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|phone',
            'password' => 'required|min:8|max:200|confirmed',
            'terms' => 'required|in:1',
        ], ['terms' => 'Accepting the terms']);
        $errors = $v->errors();
        if (!isset($errors['email']) && auth()->emailTaken((string) $r->post('email'))) {
            $errors['email'] = 'This email is already registered or awaiting verification. If you started registration, request a fresh verification link.';
        }
        if ($errors) {
            return $this->fail($errors, $r->post, '/register');
        }
        $d = $v->data();
        try {
            auth()->register($d);
        } catch (\RuntimeException $e) {
            return $this->fail(['email' => $e->getMessage()], $r->post, '/register');
        }
        session()->flash('old', ['email' => $d['email']]);
        flash('success', 'Check your inbox to verify your email. Your account will only be created after you confirm it.');
        return $this->redirect('/verify-email');
    }

    public function showVerify(Request $r): Response
    {
        page_title('Verify your email');
        \App\Core\View::set('noindex', true);
        return $this->view('auth/verify-email', [], 'auth');
    }

    public function verify(Request $r, string $token): Response
    {
        if (!auth()->verifyEmail($token)) {
            flash('error', 'That verification link is invalid or has expired. Request a new one.');
            return $this->redirect('/verify-email');
        }
        flash('success', 'Your email is verified and your SmartStudyPro account has now been created. You can sign in.');
        return $this->redirect('/login');
    }

    public function resendVerification(Request $r): Response
    {
        $v = Validator::make($r->post, ['email' => 'required|email']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/verify-email');
        }
        $email = strtolower(trim($v->data()['email']));
        $ip = $r->ip();
        $limiter = new \App\Core\RateLimiter(db());
        if (!$limiter->hitWithinLimits(['resend:email:' . $email => 5, 'resend:ip:' . $ip => 20], 3600)) {
            flash('error', 'Too many verification requests. Please try again later.');
            return $this->redirect('/verify-email');
        }
        auth()->resendEmailVerification($email);
        flash('success', 'If that address needs verification, a new link has been sent. Check your inbox.');
        return $this->redirect('/verify-email');
    }

    public function showForgot(Request $r): Response
    {
        page_title('Reset your password');
        return $this->view('auth/forgot', [], 'auth');
    }

    public function forgot(Request $r): Response
    {
        $v = Validator::make($r->post, ['email' => 'required|email']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/forgot-password');
        }
        $email = strtolower(trim($v->data()['email']));
        $ip = $r->ip();
        $limiter = new \App\Core\RateLimiter(db());
        if (!$limiter->hitWithinLimits(['forgot:email:' . $email => 5, 'forgot:ip:' . $ip => 20], 3600)) {
            flash('error', 'Too many password reset requests. Please try again later.');
            return $this->redirect('/forgot-password');
        }
        auth()->requestPasswordReset($email);
        flash('success', 'If that email has an account, a reset link is on its way. It works for 60 minutes.');
        return $this->redirect('/login');
    }

    public function showReset(Request $r, string $token): Response
    {
        if (!auth()->validResetToken($token)) {
            flash('error', 'That reset link is invalid or has expired. Request a new one.');
            return $this->redirect('/forgot-password');
        }
        page_title('Choose a new password');
        return $this->view('auth/reset', ['token' => $token], 'auth');
    }

    public function reset(Request $r, string $token): Response
    {
        $v = Validator::make($r->post, ['password' => 'required|min:8|max:200|confirmed']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/reset-password/' . $token);
        }
        if (!auth()->resetPassword($token, $v->data()['password'])) {
            flash('error', 'That reset link is invalid or has expired. Request a new one.');
            return $this->redirect('/forgot-password');
        }
        flash('success', 'Password updated. Sign in with your new password.');
        return $this->redirect('/login');
    }
}
