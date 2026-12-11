<?php

use App\Controllers\CartController;
use App\Controllers\CatalogueController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\MediaController;
use App\Controllers\MfaController;
use App\Controllers\PaymentController;
use App\Controllers\Student\CertificateController;
use App\Core\Router;

return function (Router $r): void {
    $r->get('/', [HomeController::class, 'home']);
    $r->get('/courses', [CatalogueController::class, 'courses']);
    $r->get('/courses/{slug}', [CatalogueController::class, 'course']);
    $r->get('/products', [CatalogueController::class, 'products']);
    $r->get('/products/{slug}', [CatalogueController::class, 'product']);
    $r->get('/media/{id}', [MediaController::class, 'show']);
    $r->get('/verify/{number}', [CertificateController::class, 'verify']);
    $r->get('/verify', [CertificateController::class, 'verifyForm']);
    $r->post('/verify', [CertificateController::class, 'verifyLookup']);
    $r->get('/health', fn () => ['status' => 'ok']);
    $r->get('/cookies', [HomeController::class, 'cookies']);
    $r->get('/sitemap.xml', [HomeController::class, 'sitemap']);
    $r->get('/robots.txt', [HomeController::class, 'robots']);
    $r->get('/llms.txt', [HomeController::class, 'llms']);

    $r->get('/cart', [CartController::class, 'show']);
    $r->post('/cart/add', [CartController::class, 'add'], ['throttle:cart,60,60']);
    $r->post('/cart/update', [CartController::class, 'update']);
    $r->post('/cart/remove', [CartController::class, 'remove']);

    $r->group(['middleware' => ['auth']], function (Router $r) {
        $r->get('/account/security', [MfaController::class, 'security']);
        $r->post('/account/security/totp/start', [MfaController::class, 'startTotp'], ['throttle:mfa-setup,8,900']);
        $r->post('/account/security/totp/confirm', [MfaController::class, 'confirmTotp'], ['throttle:mfa-confirm,10,600']);
        $r->post('/account/security/totp/disable', [MfaController::class, 'disableTotp'], ['throttle:mfa-disable,5,900']);
        $r->post('/account/security/sessions/{id}/revoke', [MfaController::class, 'revokeSession'], ['throttle:session-revoke,10,900']);
        $r->post('/account/security/sessions/revoke-others', [MfaController::class, 'revokeOtherSessions'], ['throttle:session-revoke-others,5,900']);
        $r->post('/account/security/passkeys/reauth/options', [MfaController::class, 'passkeyReauthOptions'], ['throttle:passkey-reauth,8,600']);
        $r->post('/account/security/passkeys/reauth/verify', [MfaController::class, 'verifyPasskeyReauth'], ['throttle:passkey-reauth-verify,8,600']);
        $r->post('/account/security/passkeys/options', [MfaController::class, 'passkeyRegistrationOptions'], ['throttle:passkey-options,8,600']);
        $r->post('/account/security/passkeys', [MfaController::class, 'finishPasskeyRegistration'], ['throttle:passkey-register,8,600']);
        $r->post('/account/security/passkeys/{id}/remove', [MfaController::class, 'removePasskey'], ['throttle:passkey-remove,5,900']);
        $r->get('/checkout', [CheckoutController::class, 'show']);
        $r->post('/checkout', [CheckoutController::class, 'place'], ['throttle:checkout,20,600']);
        $r->post('/orders/{id}/pay', [CheckoutController::class, 'pay'], ['throttle:pay,10,600']);
        $r->post('/orders/{id}/cancel', [CheckoutController::class, 'cancel']);
        $r->get('/payments/return/{id}', [PaymentController::class, 'return']);
        $r->get('/payments/cancel/{id}', [PaymentController::class, 'cancelled']);
        $r->get('/payments/demo/{ref}', [PaymentController::class, 'demo']);
        $r->post('/payments/demo/{ref}', [PaymentController::class, 'demoComplete']);
    });
    $r->post('/payments/webhook/{provider}', [PaymentController::class, 'webhook'], ['throttle:dpo-webhook,30,60']);

    $r->post('/contact', [HomeController::class, 'contact'], ['throttle:contact,20,3600']);
    $r->get('/{slug}', [HomeController::class, 'page']);
};
