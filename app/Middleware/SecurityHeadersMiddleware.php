<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class SecurityHeadersMiddleware
{
    public static function apply(Response $response, Request $request): Response
    {
        $csp = "default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/; worker-src 'self' blob: https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data: https:; media-src 'self' https:; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self' https://secure.3gdirectpay.com; frame-ancestors 'self'";
        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => $csp,
        ];
        foreach ($defaults as $name => $value) {
            if (!isset($response->headers[$name])) {
                $response->headers[$name] = $value;
            }
        }
        if ($request->isSecure()) {
            $response->headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        $isStatic = isset($response->headers['Cache-Control']);
        if (!$isStatic) {
            $response->headers['Cache-Control'] = 'no-store, private';
        }
        return $response;
    }
}
