<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class DeveloperMiddleware
{
    public function handle(Request $request, callable $next, array $args = []): Response
    {
        if (!auth()->isDeveloper()) {
            throw new HttpException(404, 'Not found');
        }
        return $next($request);
    }
}
