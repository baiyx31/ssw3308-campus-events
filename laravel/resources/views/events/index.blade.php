@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <h1 class="mb-3">Campus Events Portal</h1>
    <p class="lead">Browse upcoming campus activities and register your interest.</p>

    <section id="featured" class="mb-5" aria-labelledby="featured-heading">
        <h2 id="featured-heading" class="mb-3">Featured Events</h2>
        <div class="row g-4">
            @foreach ($events as $event)
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title h5">{{ $event['title'] }}</h3>
                            <p class="card-text">{{ $event['description'] }}</p>
                            <p class="card-text small text-body-secondary mb-2">
                                {{ $event['starts_at'] }} &middot; {{ $event['venue'] }}
                            </p>
                            <span class="badge text-bg-primary">{{ $event['category'] }}</span>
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

    @include('partials.registration-form', ['selectedEventId' => null])
@endsection
