@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <h1 class="mb-3">Campus Events Portal</h1>
    <p class="lead">Browse upcoming campus activities and register.</p>

    <section id="featured" class="mb-5" aria-labelledby="featured-heading">
        <h2 id="featured-heading" class="mb-3">Upcoming Events</h2>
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

    @include('partials.registration-form', ['selectedEventId' => null])
@endsection
