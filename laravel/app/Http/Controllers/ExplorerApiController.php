<?php

namespace App\Http\Controllers;

use App\Exceptions\RegistrationRejected;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * JSON endpoints used by the Vue explorer (Lab 6).
 *
 * GET  /explorer/api/events         paginated published events (q, category, availability, page)
 * POST /explorer/api/registrations  create a registration (CSRF protected, 201 / 422)
 */
class ExplorerApiController extends Controller
{
    public const PER_PAGE = 6;

    public function index(Request $request): JsonResponse
    {
        // Invalid filter values are a client error (422), not silently ignored.
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Event::CATEGORIES)],
            'availability' => ['nullable', Rule::in(['open', 'full'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $q = trim((string) ($filters['q'] ?? ''));

        $page = Event::published()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', '%'.$q.'%')
                        ->orWhere('description', 'like', '%'.$q.'%')
                        ->orWhere('venue', 'like', '%'.$q.'%');
                });
            })
            ->when(($filters['category'] ?? null) !== null, fn ($query) => $query->where('category', $filters['category']))
            ->when(($filters['availability'] ?? null) === 'open', fn ($query) => $query->where('remaining_capacity', '>', 0))
            ->when(($filters['availability'] ?? null) === 'full', fn ($query) => $query->where('remaining_capacity', 0))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Event $event) => $this->eventJson($event))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function store(StoreRegistrationRequest $request, RegistrationService $service): JsonResponse
    {
        // StoreRegistrationRequest is the same Form Request as the Blade form, so the
        // server rules stay authoritative. A JSON request gets a 422 {message, errors}.
        $data = $request->validated();

        try {
            $registration = $service->register((int) $data['event_id'], [
                'name' => $data['name'],
                'email' => $data['email'],
                'attendance_mode' => $data['attendance_mode'],
                'accessibility_needs' => $data['attendance_mode'] === 'in_person'
                    ? ($data['accessibility_needs'] ?? null)
                    : null,
            ]);
        } catch (RegistrationRejected $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['event_id' => [$e->getMessage()]],
            ], 422);
        }

        $event = $registration->event()->first();

        return response()->json([
            'message' => 'Registration confirmed for '.$event->title.'.',
            'data' => [
                'registration_id' => $registration->id,
                'event' => $this->eventJson($event),
            ],
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function eventJson(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'venue' => $event->venue,
            'category' => $event->category,
            'starts_at' => $event->starts_at->toIso8601String(),
            'capacity' => $event->capacity,
            'remaining' => $event->remaining_capacity,
            'is_full' => $event->remaining_capacity < 1,
        ];
    }
}
