<?php

use App\Controllers\AuthController;
use App\Controllers\MfaController;
use App\Core\Router;

return function (Router $r): void {
    $r->post('/auth/google/consent', [\App\Controllers\GoogleAuthController::class, 'consent']);
    $r->get('/auth/google', [\App\Controllers\GoogleAuthController::class, 'start'], ['throttle:google-auth,20,900']);
    $r->get('/auth/google/callback', [\App\Controllers\GoogleAuthController::class, 'callback'], ['throttle:google-callback,20,900']);
    $r->get('/mfa/challenge', [MfaController::class, 'challenge'], ['throttle:mfa-challenge,30,900']);
    $r->post('/mfa/challenge', [MfaController::class, 'verifyChallenge'], ['throttle:mfa-verify,10,600']);
    $r->post('/mfa/cancel', [MfaController::class, 'cancelChallenge']);
    $r->post('/mfa/passkey/options', [MfaController::class, 'passkeyLoginOptions'], ['throttle:mfa-passkey-options,10,600']);
    $r->post('/mfa/passkey/verify', [MfaController::class, 'verifyPasskeyLogin'], ['throttle:mfa-passkey-verify,10,600']);
    $r->get('/login', [AuthController::class, 'showLogin']);
    $r->post('/login', [AuthController::class, 'login'], ['throttle:login,40,900']);
    $r->get('/register', [AuthController::class, 'showRegister']);
    $r->get('/verify-email', [AuthController::class, 'showVerify']);
    $r->get('/verify-email/{token}', [AuthController::class, 'showVerifyToken'], ['throttle:verify-email-view,60,900']);
    $r->post('/verify-email/{token}', [AuthController::class, 'verify'], ['throttle:verify-email,10,900']);
    $r->post('/verify-email/resend', [AuthController::class, 'resendVerification'], ['throttle:verify-resend,5,3600']);
    $r->post('/register', [AuthController::class, 'register'], ['throttle:register,15,3600']);
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/forgot-password', [AuthController::class, 'showForgot']);
    $r->post('/forgot-password', [AuthController::class, 'forgot'], ['throttle:forgot,10,3600']);
    $r->get('/reset-password/{token}', [AuthController::class, 'showReset']);
    $r->post('/reset-password/{token}', [AuthController::class, 'reset'], ['throttle:reset,15,3600']);
};
