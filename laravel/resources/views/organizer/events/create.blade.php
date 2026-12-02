@extends('layouts.app')

@section('title', 'Create event')

@section('content')
    <h1>Create event</h1>
    <form method="POST" action="{{ route('organizer.events.store') }}" novalidate>
        @include('organizer.events._form')
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save event</button>
            <a href="{{ route('organizer.events.index') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
