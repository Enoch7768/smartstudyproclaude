<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware
{
    private const EXEMPT_PREFIXES = ['/payments/webhook/'];

    public function handle(Request $request, callable $next, array $args = []): Response
    {
        if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            foreach (self::EXEMPT_PREFIXES as $prefix) {
                if (str_starts_with($request->path, $prefix)) {
                    return $next($request);
                }
            }
            $expected = (string) session()->get('_csrf', '');
            $given = (string) ($request->post('_csrf') ?? $request->header('X-CSRF-Token') ?? ($request->isJson() ? ($request->json()['_csrf'] ?? $request->header('X-CSRF-Token') ?? '') : ''));
            if ($expected === '' || $given === '' || !hash_equals($expected, $given)) {
                throw new HttpException(419, 'CSRF token mismatch');
            }
        }
        return $next($request);
    }
}
