@extends('layouts.app')

@section('title', 'Edit event')

@section('content')
    <h1>Edit event</h1>
    <form method="POST" action="{{ route('organizer.events.update', $event) }}" novalidate>
        @method('PUT')
        @include('organizer.events._form')
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('organizer.events.show', $event) }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
