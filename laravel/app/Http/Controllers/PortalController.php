<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public pages for students.
 */
class PortalController extends Controller
{
    /**
     * The filter form is a normal GET form, so it works with JavaScript off.
     * With JavaScript on, resources/js/modules/event-filter.js filters the
     * same cards instantly without reloading.
     */
    public function home(Request $request): View
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'category' => in_array($request->query('category'), Event::CATEGORIES, true) ? $request->query('category') : '',
            'availability' => in_array($request->query('availability'), ['open', 'full'], true) ? $request->query('availability') : '',
        ];

        $all = Event::published()->orderBy('starts_at')->get();

        // Server-side filter (used with JavaScript off). Every published card is
        // still rendered; cards that do not match get the HTML "hidden" attribute,
        // so JavaScript can re-filter all of them without another request.
        $matchingIds = $all->filter(fn (Event $event) => $this->matches($event, $filters))
            ->pluck('id')
            ->all();

        return view('events.index', [
            'events' => $all,
            'matchingIds' => $matchingIds,
            'formEvents' => $all,
            'filters' => $filters,
            'categories' => Event::CATEGORIES,
        ]);
    }

    /**
     * Same rules as filterEvents() in resources/js/modules/event-filter.js.
     *
     * @param  array{q: string, category: string, availability: string}  $filters
     */
    private function matches(Event $event, array $filters): bool
    {
        $haystack = mb_strtolower($event->title.' '.$event->description.' '.$event->venue);

        if ($filters['q'] !== '' && ! str_contains($haystack, mb_strtolower($filters['q']))) {
            return false;
        }

        if ($filters['category'] !== '' && $event->category !== $filters['category']) {
            return false;
        }

        $state = $event->remaining_capacity > 0 ? 'open' : 'full';

        return $filters['availability'] === '' || $filters['availability'] === $state;
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'published', 404);

        return view('events.show', [
            'event' => $event,
            'formEvents' => Event::published()->orderBy('starts_at')->get(),
        ]);
    }
}
