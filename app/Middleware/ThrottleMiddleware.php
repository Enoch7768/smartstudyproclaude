<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class ThrottleMiddleware
{
    public function handle(Request $request, callable $next, array $args = []): Response
    {
        [$name, $max, $window] = array_pad($args, 3, null);
        $max = (int) ($max ?? 30);
        $window = (int) ($window ?? 60);
        $limiter = app('rate');
        $key = 'throttle:' . $name . ':' . $request->ip() . ':' . (auth()->id() ?? 0);
        $hits = $limiter->hit($key, $window);
        if ($hits > $max) {
            $retry = max(1, $limiter->retryAfter($key, $window));
            $headers = ['Retry-After' => (string) $retry];
            if ($name === 'dpo-webhook') {
                return Response::text('<?xml version="1.0" encoding="utf-8"?><API3G><Response>ERROR</Response></API3G>', 429, 'application/xml')->header('Retry-After', (string) $retry);
            }
            throw new HttpException(429, 'Too many requests. Try again in ' . $retry . ' seconds.', $headers);
        }
        return $next($request);
    }
}
