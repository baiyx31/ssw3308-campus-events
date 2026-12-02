@extends('layouts.app')

@section('title', 'Organizer: events')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0">Manage events</h1>
        <a class="btn btn-primary" href="{{ route('organizer.events.create') }}">Create event</a>
    </div>

    <form method="GET" action="{{ route('organizer.events.index') }}" class="row g-2 align-items-end mb-3" role="search">
        <div class="col-12 col-md-5">
            <label for="q" class="form-label">Search title or venue</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" maxlength="100">
        </div>
        <div class="col-12 col-md-4">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Filter</button>
            <a href="{{ route('organizer.events.index') }}" class="btn btn-link">Clear</a>
        </div>
    </form>

    <p class="text-body-secondary small">Showing {{ $events->firstItem() ?? 0 }}–{{ $events->lastItem() ?? 0 }} of {{ $events->total() }} events</p>

    @if ($events->isEmpty())
        <p>No events match these filters.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <caption class="visually-hidden">Events</caption>
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Starts</th>
                        <th scope="col">Status</th>
                        <th scope="col">Seats</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></td>
                            <td>{{ $event->starts_at->format('j M Y, H:i') }}</td>
                            <td><span class="badge text-bg-light border">{{ ucfirst($event->status) }}</span></td>
                            <td>{{ $event->registrations_count }} / {{ $event->capacity }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.events.edit', $event) }}">Edit<span class="visually-hidden"> {{ $event->title }}</span></a>
                                <a class="btn btn-sm btn-outline-danger" href="{{ route('organizer.events.delete', $event) }}">Delete<span class="visually-hidden"> {{ $event->title }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $events->links('pagination::bootstrap-5') }}
    @endif
@endsection
