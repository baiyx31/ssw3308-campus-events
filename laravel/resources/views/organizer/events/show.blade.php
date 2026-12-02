@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Manage events</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
        </ol>
    </nav>
    <h1>{{ $event->title }}</h1>
    <dl class="row">
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ ucfirst($event->status) }}</dd>
        <dt class="col-sm-3">Starts</dt><dd class="col-sm-9">{{ $event->starts_at->format('l, j F Y, g:i A') }}</dd>
        <dt class="col-sm-3">Venue</dt><dd class="col-sm-9">{{ $event->venue }}</dd>
        <dt class="col-sm-3">Category</dt><dd class="col-sm-9">{{ $event->category }}</dd>
        <dt class="col-sm-3">Capacity</dt><dd class="col-sm-9">{{ $event->capacity }} ({{ $event->remaining_capacity }} left)</dd>
        <dt class="col-sm-3">Description</dt><dd class="col-sm-9">{{ $event->description }}</dd>
    </dl>
    <div class="d-flex gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="{{ route('organizer.events.edit', $event) }}">Edit</a>
        <a class="btn btn-outline-danger" href="{{ route('organizer.events.delete', $event) }}">Delete</a>
    </div>

    <h2 class="h4">Registrations ({{ $event->registrations_count }})</h2>
    @if ($event->registrations->isEmpty())
        <p>No registrations yet.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Mode</th></tr></thead>
                <tbody>
                    @foreach ($event->registrations as $registration)
                        <tr>
                            <td>{{ $registration->name }}</td>
                            <td>{{ $registration->email }}</td>
                            <td>{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
