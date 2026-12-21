<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',               // never guess a file type
            'X-Frame-Options' => 'DENY',                         // no clickjacking (older browsers)
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            // No script-src yet: Bootstrap comes from a CDN and Vite uses its own dev server
            'Content-Security-Policy' => "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'",
        ]);

        // Only over HTTPS in production: on localhost it would lock the browser out of http://
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
