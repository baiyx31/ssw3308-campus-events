@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <h1 class="mb-3">Campus Events Portal</h1>
    <p class="lead">Browse upcoming campus activities and register.</p>

    <section id="about" class="mb-5" aria-labelledby="about-heading">
        <h2 id="about-heading">About</h2>
        <p>This portal publishes all campus events for university students.</p>
        <p>
            <a href="https://www.upm.edu.my">UPM</a>
            <br>
            <a href="#featured">Jump to Featured Events</a>
        </p>
        <img src="{{ asset('images/upm.png') }}" alt="This is the UPM school emblem." class="img-fluid emblem-img">
    </section>

    <section id="featured" class="mb-5" aria-labelledby="featured-heading">
        <h2 id="featured-heading" class="mb-3">Featured Events</h2>

        {{-- A normal GET form: works on its own with JavaScript turned off. --}}
        <form method="GET" action="{{ route('home') }}" class="row g-2 align-items-end mb-3" role="search"
              data-event-filter-form>
            <div class="col-12 col-md-5">
                <label for="filter-q" class="form-label">Search</label>
                <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" maxlength="100"
                       class="form-control" placeholder="Title, description or venue">
            </div>
            <div class="col-6 col-md-3">
                <label for="filter-category" class="form-label">Category</label>
                <select id="filter-category" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-availability" class="form-label">Seats</label>
                <select id="filter-availability" name="availability" class="form-select">
                    <option value="">Any</option>
                    <option value="open" @selected($filters['availability'] === 'open')>Seats left</option>
                    <option value="full" @selected($filters['availability'] === 'full')>Full</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary">Filter</button>
                <a class="btn btn-link" href="{{ route('home') }}">Clear</a>
            </div>
        </form>

        <p id="event-result-count" class="fw-semibold" data-result-count>
            Showing {{ count($matchingIds) }} of {{ $events->count() }} events
        </p>
        <div id="event-filter-status" class="visually-hidden" aria-live="polite" data-filter-status></div>

        <div class="row g-4" data-event-list>
            @foreach ($events as $event)
                <div class="col-12 col-md-6 col-lg-4" data-event-card
                     data-title="{{ $event->title }}"
                     data-search="{{ mb_strtolower($event->title.' '.$event->description.' '.$event->venue) }}"
                     data-category="{{ $event->category }}"
                     data-available="{{ $event->remaining_capacity > 0 ? 'open' : 'full' }}"
                     @unless (in_array($event->id, $matchingIds, true)) hidden @endunless>
                    @include('partials.event-card', ['event' => $event])
                </div>
            @endforeach
        </div>
        <p class="text-body-secondary"
           data-empty-message @unless (count($matchingIds) === 0) hidden @endunless>
            No events match these filters.
        </p>
    </section>

    <section id="schedule" class="mb-5" aria-labelledby="schedule-heading">
        <h2 id="schedule-heading" class="mb-3">Event Schedule</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <caption>Upcoming campus events timetable</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Time</th>
                        <th scope="col">Event</th>
                        <th scope="col">Venue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td>{{ $event->starts_at->format('Y-m-d') }}</td>
                            <td>{{ $event->starts_at->format('H:i') }}</td>
                            <td>{{ $event->title }}</td>
                            <td>{{ $event->venue }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No events are scheduled right now.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('partials.registration-form', ['selectedEventId' => null])
@endsection
