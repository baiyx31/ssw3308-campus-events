@extends('layouts.app')

@section('title', 'Delete event')

@section('content')
    <h1>Delete this event?</h1>
    <div class="alert alert-warning" role="alert">
        <p class="mb-1"><strong>{{ $event->title }}</strong> will be deleted.</p>
        <p class="mb-0">Its {{ $event->registrations_count }} registration(s) will also be deleted. This cannot be undone.</p>
    </div>
    <form method="POST" action="{{ route('organizer.events.destroy', $event) }}" class="d-flex gap-2">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Yes, delete event</button>
        <a href="{{ route('organizer.events.show', $event) }}" class="btn btn-outline-secondary">No, keep it</a>
    </form>
@endsection
