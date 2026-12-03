<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class SessionMiddleware
{
    public function handle(Request $request, callable $next, array $args = []): Response
    {
        session()->start();
        return $next($request);
    }
}
