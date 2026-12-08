<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventIndexRequest;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\RegistrationResource;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * /api/v1/events. Authorization is done by the "can:" middleware on each
 * route in routes/api.php (EventPolicy); this class only handles HTTP.
 */
class EventController extends Controller
{
    public function __construct(private readonly EventService $events) {}

    public function index(EventIndexRequest $request): AnonymousResourceCollection
    {
        $filter = $request->validated('filter', []);
        $sort = $request->validated('sort', 'starts_at');
        $column = ltrim($sort, '-') === 'remaining' ? 'remaining_capacity' : ltrim($sort, '-');

        $events = Event::published()
            ->when($filter['q'] ?? null, function ($query, string $q) {
                $query->where(fn ($inner) => $inner
                    ->where('title', 'like', '%'.$q.'%')
                    ->orWhere('venue', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%'));
            })
            ->when($filter['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when(($filter['availability'] ?? null) === 'open', fn ($query) => $query->where('remaining_capacity', '>', 0))
            ->when(($filter['availability'] ?? null) === 'full', fn ($query) => $query->where('remaining_capacity', '<=', 0))
            ->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate((int) $request->validated('per_page', 6))
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Event $event): EventResource
    {
        return new EventResource($event->load('organizer'));
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->events->create($request->user(), $request->validated());

        return (new EventResource($event->load('organizer')))->response()->setStatusCode(201);
    }

    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        $event = $this->events->update($event, $request->user(), $request->validated());

        return new EventResource($event->load('organizer'));
    }

    public function destroy(Request $request, Event $event): Response
    {
        $this->events->delete($event, $request->user());

        return response()->noContent();
    }

    /** Attendee list for the owning organizer. */
    public function registrations(Event $event): AnonymousResourceCollection
    {
        return RegistrationResource::collection($event->registrations()->latest()->paginate(20));
    }

    /** All events (any status) owned by the logged-in organizer. */
    public function mine(Request $request): AnonymousResourceCollection
    {
        return EventResource::collection($request->user()->organizedEvents()->orderBy('starts_at')->paginate(20));
    }
}
