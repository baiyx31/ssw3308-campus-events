@extends('layouts.app')

@section('title', 'My registrations')

@section('content')
    <h1 class="mb-3">My registrations</h1>

    @if ($registrations->isEmpty())
        <p>You have not registered for any events yet. <a href="{{ route('home') }}">Browse events</a>.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <caption class="visually-hidden">Events you registered for</caption>
                <thead>
                    <tr><th scope="col">Event</th><th scope="col">Starts</th><th scope="col">Attendance</th><th scope="col">Registered</th></tr>
                </thead>
                <tbody>
                    @foreach ($registrations as $registration)
                        <tr>
                            <td>{{ $registration->event->title }}</td>
                            <td>{{ $registration->event->starts_at->format('j M Y, g:i A') }}</td>
                            <td>{{ $registration->attendance_mode === 'in_person' ? 'In person' : 'Online' }}</td>
                            <td>{{ $registration->created_at->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $registrations->links() }}
    @endif
@endsection
