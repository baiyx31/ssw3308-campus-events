<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lab 8: browser security headers on every response.
 * The Content-Security-Policy allows only our own files and the Bootstrap CDN
 * (which is also pinned with SRI hashes). It is skipped while `npm run dev`
 * is running, because the Vite dev server uses another port.
 */
class SecurityHeaders
{
    public const CSP = "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; "
        ."style-src 'self' https://cdn.jsdelivr.net; img-src 'self' data:; font-src 'self' https://cdn.jsdelivr.net; "
        ."connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', self::CSP);
        }

        // HSTS only makes sense over HTTPS (production behind TLS).
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
