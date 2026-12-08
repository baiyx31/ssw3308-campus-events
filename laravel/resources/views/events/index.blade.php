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
        @if ($events->isEmpty())
            <p class="text-body-secondary">No events are open right now. Please check again later.</p>
        @else
            <div class="row g-4">
                @foreach ($events as $event)
                    <div class="col-12 col-md-6 col-lg-4">
                        @include('partials.event-card', ['event' => $event])
                    </div>
                @endforeach
            </div>
        @endif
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
