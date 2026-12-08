@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <h1 class="mb-3">Campus Events Portal</h1>
    <p class="lead">Browse upcoming campus activities and register your interest.</p>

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
        <div class="row g-4">
            @foreach ($events as $event)
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title h5">{{ $event['title'] }} <span class="badge {{ $event['badge_class'] }}">{{ $event['badge'] }}</span></h3>
                            <p class="card-text">{{ $event['description'] }}</p>
                            <p class="card-text small text-body-secondary mb-2">
                                {{ $event['date'] }}, {{ $event['time'] }} &middot; {{ $event['venue'] }}
                            </p>
                            <p class="card-text"><small class="text-body-secondary">Category: <span class="badge {{ $event['category_class'] }}">{{ $event['category'] }}</span></small></p>
                        </div>
                        <div class="card-footer bg-transparent border-0">
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('events.show', $event['id']) }}">
                                View details<span class="visually-hidden"> for {{ $event['title'] }}</span>
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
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
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event['date'] }}</td>
                            <td>{{ $event['time'] }}</td>
                            <td>{{ $event['title'] }}</td>
                            <td>{{ $event['venue'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @include('partials.registration-form', ['selectedEventId' => null])
@endsection
