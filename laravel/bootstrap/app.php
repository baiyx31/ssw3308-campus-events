<?php

use App\Exceptions\RegistrationRejected;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ApiError;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Lab 7: correlation ID on every request, response and log line.
        $middleware->prepend(AssignCorrelationId::class);

        // Lab 7: Sanctum SPA authentication. Requests from our own pages to /api use
        // the normal session cookie and CSRF protection.
        $middleware->statefulApi();

        // Guests who open a protected Blade page are sent to the login page.
        // Lab 8: security headers, rate limit for the API, trusted hosts in production.
        // Trusted proxies come from config/trustedproxy.php (TRUSTED_PROXIES in .env).
        $middleware->append(SecurityHeaders::class);
        $middleware->throttleApi();
        $middleware->trustHosts(at: fn () => config('security.trusted_hosts')
            ?: ['^'.preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST)).'$'], subdomains: false);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Lab 7 Task 5: one JSON error shape for /api, without stack traces.
        // A full / closed / duplicate registration is an expected 409, not a server error.
        $exceptions->dontReport(RegistrationRejected::class);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiError::render($e, $request);
            }

            return null; // Blade pages keep Laravel's normal handling (redirect with errors, 404 page, ...)
        });
    })->create();
