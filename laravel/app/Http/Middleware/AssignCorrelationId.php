<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a correlation ID (Lab 7 Task 5).
 * A safe incoming X-Correlation-ID is reused, otherwise a new UUID is made.
 * The ID is added to every log line of this request and to the response header,
 * so a user can quote it and we can find the matching log lines.
 */
class AssignCorrelationId
{
    public const HEADER = 'X-Correlation-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get(self::HEADER, '');
        $id = preg_match('/\A[A-Za-z0-9-]{8,64}\z/', $incoming) ? $incoming : (string) Str::uuid();

        $request->attributes->set('correlation_id', $id);
        Log::withContext(['correlation_id' => $id]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
