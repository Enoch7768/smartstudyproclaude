<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class AdminMiddleware
{
    public function handle(Request $request, callable $next, array $args = []): Response
    {
        if (!auth()->user()) {
            if ($request->expectsJson()) {
                throw new HttpException(401, 'Authentication required');
            }
            session()->put('intended', $request->path);
            return Response::redirect('/login');
        }
        if (!auth()->isAdmin()) {
            throw new HttpException(403, 'Administrator access required');
        }
        return $next($request);
    }
}
