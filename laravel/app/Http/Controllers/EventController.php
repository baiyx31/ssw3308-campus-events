<?php

namespace App\Http\Controllers;

use App\Support\EventCatalog;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * GET / — list all events and show the registration form.
     */
    public function index(): View
    {
        return view('events.index', [
            'events' => EventCatalog::all(),
        ]);
    }

    /**
     * GET /events/{event} — show one event, or a friendly 404 page.
     */
    public function show(int $event): View
    {
        $found = EventCatalog::find($event);

        abort_if($found === null, 404);

        return view('events.show', [
            'event' => $found,
            'events' => EventCatalog::all(),
        ]);
    }
}
