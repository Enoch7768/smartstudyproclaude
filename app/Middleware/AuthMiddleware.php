<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    public function handle(Request $request, callable $next, array $args = []): Response
    {
        if (!auth()->user()) {
            if ($request->expectsJson()) {
                throw new HttpException(401, 'Authentication required');
            }
            if ($request->method === 'GET') {
                session()->put('intended', $request->path . ($request->query ? '?' . http_build_query($request->query) : ''));
            }
            flash('info', 'Please sign in to continue.');
            return Response::redirect('/login');
        }
        return $next($request);
    }
}
