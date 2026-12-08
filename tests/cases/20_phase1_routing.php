<?php

declare(strict_types=1);

use App\\Core\\Request;
use App\\Core\\Router;

T::group('Phase 1 routing: encoded path segments are decoded once');

$originalUri = $_SERVER['REQUEST_URI'] ?? null;
$originalMethod = $_SERVER['REQUEST_METHOD'] ?? null;
try {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/products/Chapter%252FTwo';
    $request = Request::capture();
    $router = new Router();
    $router->get('/products/{slug}', static fn () => null);
    [, $params] = $router->match($request);
    T::eq($request->path, '/products/Chapter%252FTwo', 'captured request paths retain percent encoding until route matching');
    T::eq($params['slug'], 'Chapter%2FTwo', 'a double-encoded separator is decoded only once');
    $_SERVER['REQUEST_URI'] = '/products/Science%20Projects';
    $request = Request::capture();
    [, $params] = $router->match($request);
    T::eq($params['slug'], 'Science Projects', 'ordinary encoded characters are decoded once for route parameters');
} finally {
    if ($originalUri === null) unset($_SERVER['REQUEST_URI']); else $_SERVER['REQUEST_URI'] = $originalUri;
    if ($originalMethod === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $originalMethod;
}
