<?php

namespace App\Support;

use App\Exceptions\RegistrationRejected;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One JSON error shape for everything under /api (Lab 7 Task 5):
 *
 *   { "message": "...", "status": 404, "code": "not_found",
 *     "correlation_id": "...", "errors": { "field": ["..."] } }   // errors only for 422
 *
 * Messages are fixed texts, so no exception message, class name, SQL,
 * file path or stack trace can reach the client, even with APP_DEBUG=true.
 */
class ApiError
{
    private const TEXT = [
        400 => ['bad_request', 'The request could not be understood.'],
        401 => ['unauthenticated', 'Please log in first.'],
        403 => ['forbidden', 'You are not allowed to do this.'],
        404 => ['not_found', 'The requested resource was not found.'],
        405 => ['method_not_allowed', 'This method is not allowed here.'],
        409 => ['conflict', 'The request conflicts with the current state.'],
        419 => ['csrf_token_mismatch', 'Your session expired. Reload the page and try again.'],
        422 => ['validation_failed', 'The given data was invalid.'],
        429 => ['too_many_requests', 'Too many attempts. Please wait and try again.'],
        500 => ['server_error', 'Something went wrong on our side.'],
    ];

    public static function render(Throwable $e, Request $request): JsonResponse
    {
        $status = match (true) {
            $e instanceof AuthenticationException => 401,
            $e instanceof ValidationException => 422,
            $e instanceof RegistrationRejected => 409,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 500,
        };

        [$code, $message] = self::TEXT[$status] ?? [($status >= 500 ? 'server_error' : 'error'), ($status >= 500 ? self::TEXT[500][1] : 'The request failed.')];

        // Business-rule messages and validation messages are written by us, so they are safe to show.
        if ($e instanceof RegistrationRejected) {
            $message = $e->getMessage();
        }

        $body = [
            'message' => $message,
            'status' => $status,
            'code' => $code,
            'correlation_id' => $request->attributes->get('correlation_id'),
        ];

        if ($e instanceof ValidationException) {
            $body['errors'] = $e->errors();
        }

        if (in_array($status, [401, 403, 409], true)) {
            Log::warning('api.'.$code, [
                'operation' => $request->route()?->getName(),
                'user_id' => $request->user()?->id,
                'resource_ids' => self::resourceIds($request),
            ]);
        }

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json($body, $status, $headers);
    }

    /**
     * Only the numeric ids from the URL, never the request body.
     *
     * @return array<string, int|string>
     */
    private static function resourceIds(Request $request): array
    {
        $ids = [];
        foreach ($request->route()?->parameters() ?? [] as $name => $value) {
            $ids[$name] = is_object($value) && method_exists($value, 'getKey') ? $value->getKey() : (string) $value;
        }

        return $ids;
    }
}
