<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /events/{event}/availability — JSON for resources/js/modules/api.js.
 */
class AvailabilityController extends Controller
{
    public const SIMULATIONS = ['slow', '404', '422', '500', 'badjson'];

    public function __invoke(Request $request, Event $event): JsonResponse|Response
    {
        // Manual-test helper (Lab 5 Task 5). Only works when APP_ENV=local,
        // never in testing or production.
        if (app()->environment('local') && in_array($request->query('simulate'), self::SIMULATIONS, true)) {
            $simulated = $this->simulate((string) $request->query('simulate'));
            if ($simulated !== null) {
                return $simulated;
            }
        }

        if ($event->status !== 'published') {
            return response()->json([
                'message' => 'Registration is closed for this event.',
            ], 422);
        }

        return response()->json([
            'id' => $event->id,
            'title' => $event->title,
            'capacity' => $event->capacity,
            'remaining' => $event->remaining_capacity,
            'is_full' => $event->remaining_capacity < 1,
        ]);
    }

    private function simulate(string $mode): JsonResponse|Response|null
    {
        return match ($mode) {
            'slow' => $this->sleepThenContinue(),
            '404' => response()->json(['message' => 'Event not found.'], 404),
            '422' => response()->json(['message' => 'Registration is closed for this event.'], 422),
            '500' => response()->json(['message' => 'Server error.'], 500),
            'badjson' => response('{"remaining": 5,', 200, ['Content-Type' => 'application/json']),
        };
    }

    private function sleepThenContinue(): null
    {
        sleep(3);

        return null;
    }
}
