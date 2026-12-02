@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Events</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
        </ol>
    </nav>

    <article class="mb-5">
        <h1>{{ $event->title }}</h1>
        <p class="lead">{{ $event->description }}</p>
        <dl class="row">
            <dt class="col-sm-3">Date and time</dt>
            <dd class="col-sm-9">{{ $event->starts_at->format('l, j F Y, g:i A') }}</dd>
            <dt class="col-sm-3">Venue</dt>
            <dd class="col-sm-9">{{ $event->venue }}</dd>
            <dt class="col-sm-3">Category</dt>
            <dd class="col-sm-9">{{ $event->category }}</dd>
            <dt class="col-sm-3">Seats left</dt>
            <dd class="col-sm-9">{{ $event->remaining_capacity }} of {{ $event->capacity }}</dd>
        </dl>
    </article>

    @include('partials.registration-form', ['selectedEventId' => $event->id])
@endsection
