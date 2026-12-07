<?php

use App\Controllers\CartController;
use App\Controllers\CatalogueController;
use App\Controllers\ContentCollectionController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\FormController;
use App\Controllers\MediaController;
use App\Controllers\PaymentController;
use App\Controllers\Student\CertificateController;
use App\Core\Router;

return function (Router $r): void {
    $r->get('/', [HomeController::class, 'home']);
    $r->get('/collections/{collection}', [ContentCollectionController::class, 'index']);
    $r->get('/collections/{collection}/{entry}', [ContentCollectionController::class, 'show']);
    $r->get('/courses', [CatalogueController::class, 'courses']);
    $r->get('/courses/{slug}', [CatalogueController::class, 'course']);
    $r->get('/products', [CatalogueController::class, 'products']);
    $r->get('/products/{slug}', [CatalogueController::class, 'product']);
    $r->get('/media/{id}', [MediaController::class, 'show']);
    $r->get('/verify/{number}', [CertificateController::class, 'verify']);
    $r->get('/verify', [CertificateController::class, 'verifyForm']);
    $r->post('/verify', [CertificateController::class, 'verifyLookup']);
    $r->get('/health', fn () => ['status' => 'ok']);
    $r->get('/sitemap.xml', [HomeController::class, 'sitemap']);
    $r->get('/robots.txt', [HomeController::class, 'robots']);

    $r->get('/cart', [CartController::class, 'show']);
    $r->post('/cart/add', [CartController::class, 'add'], ['throttle:cart,60,60']);
    $r->post('/cart/update', [CartController::class, 'update']);
    $r->post('/cart/remove', [CartController::class, 'remove']);

    $r->group(['middleware' => ['auth']], function (Router $r) {
        $r->get('/checkout', [CheckoutController::class, 'show']);
        $r->post('/checkout', [CheckoutController::class, 'place'], ['throttle:checkout,20,600']);
        $r->post('/orders/{id}/pay', [CheckoutController::class, 'pay'], ['throttle:pay,10,600']);
        $r->post('/orders/{id}/cancel', [CheckoutController::class, 'cancel']);
        $r->get('/payments/return/{id}', [PaymentController::class, 'return']);
        $r->get('/payments/cancel/{id}', [PaymentController::class, 'cancelled']);
        $r->get('/payments/demo/{ref}', [PaymentController::class, 'demo']);
        $r->post('/payments/demo/{ref}', [PaymentController::class, 'demoComplete']);
    });
    $r->post('/payments/webhook/{provider}', [PaymentController::class, 'webhook']);

    $r->post('/contact', [HomeController::class, 'contact'], ['throttle:contact,20,3600']);
    $r->post('/forms/submit', [FormController::class, 'submit'], ['throttle:contact,20,3600']);
    $r->get('/{slug}', [HomeController::class, 'page']);
};
