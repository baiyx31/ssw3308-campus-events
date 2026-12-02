<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

/**
 * Public pages for students. (In Lab 3 these lived in EventController;
 * Lab 4 gives EventController to the organizer CRUD, as the lab sheet requires.)
 */
class PortalController extends Controller
{
    public function home(): View
    {
        $events = Event::published()->orderBy('starts_at')->get();

        return view('events.index', ['events' => $events]);
    }

    public function show(Event $event): View
    {
        // Draft, cancelled and completed events are not public: friendly 404.
        abort_unless($event->status === 'published', 404);

        return view('events.show', [
            'event' => $event,
            'events' => Event::published()->orderBy('starts_at')->get(),
        ]);
    }
}
