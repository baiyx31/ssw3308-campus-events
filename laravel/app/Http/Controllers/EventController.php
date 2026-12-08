<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Organizer CRUD for events (Blade pages). Access is checked by the
 * auth + "can:" middleware in routes/web.php (EventPolicy); the rules for
 * owner, seats and capacity live in EventService.
 */
class EventController extends Controller
{
    public function __construct(private readonly EventService $events) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
        ];

        $events = $request->user()->organizedEvents() // only MY events
            ->withCount('registrations')
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('title', 'like', '%'.$filters['q'].'%')
                        ->orWhere('venue', 'like', '%'.$filters['q'].'%');
                });
            })
            ->when(in_array($filters['status'], Event::STATUSES, true), fn ($query) => $query->where('status', $filters['status']))
            ->orderBy('starts_at')
            ->paginate(5)
            ->withQueryString(); // keep the filters on page 2, 3, ...

        return view('organizer.events.index', [
            'events' => $events,
            'filters' => $filters,
            'statuses' => Event::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('organizer.events.create', ['event' => new Event, 'statuses' => Event::STATUSES]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = $this->events->create($request->user(), $request->validated());

        return redirect()->route('organizer.events.show', $event)
            ->with('success', 'Event "'.$event->title.'" was created.');
    }

    public function show(Event $event): View
    {
        $event->loadCount('registrations')->load(['registrations' => fn ($q) => $q->latest()]);

        return view('organizer.events.show', ['event' => $event]);
    }

    public function edit(Event $event): View
    {
        return view('organizer.events.edit', ['event' => $event, 'statuses' => Event::STATUSES]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $event = $this->events->update($event, $request->user(), $request->validated());

        return redirect()->route('organizer.events.show', $event)
            ->with('success', 'Event "'.$event->title.'" was updated.');
    }

    /**
     * GET confirmation page shown before a delete (works without JavaScript).
     */
    public function confirmDelete(Event $event): View
    {
        $event->loadCount('registrations');

        return view('organizer.events.delete', ['event' => $event]);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $title = $event->title;
        $this->events->delete($event, $request->user());

        return redirect()->route('organizer.events.index')
            ->with('success', 'Event "'.$title.'" was deleted.');
    }
}
