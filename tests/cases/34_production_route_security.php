<?php

declare(strict_types=1);

use App\Core\Kernel;

T::group('Production security: every private route has an explicit role boundary');
T::fresh();

$routes = app('router')->routes();
T::ok(count($routes) >= 100, 'route inventory is loaded before security assertions');

$missing = [];
$protectedCounts = ['student' => 0, 'admin' => 0, 'developer' => 0];
foreach ($routes as $route) {
    $path = (string) ($route['path'] ?? '');
    $middleware = $route['middleware'] ?? [];
    $has = static fn (string $name): bool => in_array($name, $middleware, true);

    if (str_starts_with($path, '/admin/diagnostics')) {
        if (!$has('developer')) {
            $missing[] = $path . ' missing developer middleware';
        } else {
            $protectedCounts['developer']++;
        }
        continue;
    }

    if (str_starts_with($path, '/admin')) {
        if (!$has('admin')) {
            $missing[] = $path . ' missing admin middleware';
        } else {
            $protectedCounts['admin']++;
        }
        continue;
    }

    if (str_starts_with($path, '/dashboard') || str_starts_with($path, '/learn') || str_starts_with($path, '/account/security')) {
        if (!$has('auth')) {
            $missing[] = $path . ' missing authentication middleware';
        } else {
            $protectedCounts['student']++;
        }
    }
}

T::eq($missing, [], 'all dashboard, learning, account-security, admin and developer routes declare their required middleware');
T::ok($protectedCounts['student'] > 20, 'student route coverage includes the dashboard and learning surface');
T::ok($protectedCounts['admin'] > 50, 'admin route coverage includes the administration surface');
T::ok($protectedCounts['developer'] >= 3, 'diagnostics endpoints are developer-only');

T::group('Production security: anonymous requests are denied at route boundaries');
$guest = new Client();
T::eq($guest->get('/dashboard')->status, 302, 'anonymous browser cannot access student dashboard');
T::eq($guest->loc(), '/login', 'student dashboard redirects anonymous browser to sign in');
T::eq($guest->get('/learn/private-course')->status, 302, 'anonymous browser cannot access learning player');
T::eq($guest->get('/account/security')->status, 302, 'anonymous browser cannot access account security');
T::eq($guest->get('/admin')->status, 302, 'anonymous browser cannot access admin area');
T::eq($guest->get('/admin/diagnostics')->status, 404, 'developer diagnostics do not disclose their existence to anonymous users');

$apiGuest = new Client();
T::eq($apiGuest->get('/dashboard/ai', ['Accept' => 'application/json'])->status, 401, 'JSON student endpoint returns 401 without authentication');

T::group('Production security: authenticated non-admin cannot access privileged areas');
T::fresh();
make_user('route-policy-student@example.com', 'Route Policy Student', 'student');
$student = new Client();
$student->login('route-policy-student@example.com');
T::eq($student->get('/dashboard')->status, 200, 'authenticated student can access own dashboard');
T::eq($student->get('/admin')->status, 403, 'student cannot access administrator routes');
T::eq($student->get('/admin/diagnostics')->status, 404, 'student cannot discover developer diagnostics');

T::group('Production security: administrator cannot access developer diagnostics by role alone');
T::fresh();
make_user('route-policy-admin@example.com', 'Route Policy Admin', 'admin');
$admin = new Client();
$admin->login('route-policy-admin@example.com');
T::eq($admin->get('/admin')->status, 200, 'administrator can access admin area');
T::eq($admin->get('/admin/diagnostics')->status, 404, 'administrator outside developer allow-list cannot access diagnostics');

T::group('Production security: response headers are applied consistently');
$plainRequest = new \\App\\Core\\Request('GET', '/');
$plainResponse = \\App\\Middleware\\SecurityHeadersMiddleware::apply(\\App\\Core\\Response::html('public page'), $plainRequest);
T::eq($plainResponse->headers['X-Content-Type-Options'] ?? null, 'nosniff', 'responses prevent MIME-type sniffing');
T::eq($plainResponse->headers['X-Frame-Options'] ?? null, 'SAMEORIGIN', 'responses prevent cross-origin framing');
T::eq($plainResponse->headers['Referrer-Policy'] ?? null, 'strict-origin-when-cross-origin', 'responses use a restrictive referrer policy');
T::contains($plainResponse->headers['Content-Security-Policy'] ?? '', "object-src 'none'", 'CSP disables plugin content');
T::contains($plainResponse->headers['Content-Security-Policy'] ?? '', "frame-ancestors 'self'", 'CSP restricts which origins can frame the app');
T::eq($plainResponse->headers['Cache-Control'] ?? null, 'no-store, private', 'dynamic responses are not stored by shared caches');
T::ok(!isset($plainResponse->headers['Strict-Transport-Security']), 'HSTS is not emitted for an insecure request');

$secureRequest = new \\App\\Core\\Request('GET', '/', [], [], [], ['HTTPS' => 'on']);
$secureResponse = \\App\\Middleware\\SecurityHeadersMiddleware::apply(\\App\\Core\\Response::html('secure page'), $secureRequest);
T::eq($secureResponse->headers['Strict-Transport-Security'] ?? null, 'max-age=31536000; includeSubDomains', 'HTTPS responses enable one-year HSTS');

$privateFileResponse = new \\App\\Core\\Response('', 200, ['Cache-Control' => 'private, no-store']);
$privateFileResponse = \\App\\Middleware\\SecurityHeadersMiddleware::apply($privateFileResponse, $secureRequest);
T::eq($privateFileResponse->headers['Cache-Control'], 'private, no-store', 'existing private file cache policy is preserved');
