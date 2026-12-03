<?php

use App\Controllers\AuthController;
use App\Core\Router;

return function (Router $r): void {
    $r->get('/login', [AuthController::class, 'showLogin']);
    $r->post('/login', [AuthController::class, 'login'], ['throttle:login,40,900']);
    $r->get('/register', [AuthController::class, 'showRegister']);
    $r->post('/register', [AuthController::class, 'register'], ['throttle:register,15,3600']);
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/forgot-password', [AuthController::class, 'showForgot']);
    $r->post('/forgot-password', [AuthController::class, 'forgot'], ['throttle:forgot,10,3600']);
    $r->get('/reset-password/{token}', [AuthController::class, 'showReset']);
    $r->post('/reset-password/{token}', [AuthController::class, 'reset'], ['throttle:reset,15,3600']);
};
