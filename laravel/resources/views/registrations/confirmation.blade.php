@extends('layouts.app')

@section('title', 'Registration received')

@section('content')
    <div class="alert alert-success" role="status">
        <h1 class="h3">Registration received</h1>
        <p class="mb-0">Thank you, {{ $registration['name'] }}. We have received your registration.</p>
    </div>

    <dl class="row">
        <dt class="col-sm-3">Name</dt>
        <dd class="col-sm-9">{{ $registration['name'] }}</dd>
        <dt class="col-sm-3">Email</dt>
        <dd class="col-sm-9">{{ $registration['email'] }}</dd>
        <dt class="col-sm-3">Event</dt>
        <dd class="col-sm-9">{{ $registration['event']['title'] }}</dd>
        <dt class="col-sm-3">Attendance</dt>
        <dd class="col-sm-9">{{ $registration['attendance_mode'] === 'online' ? 'Online' : 'In person' }}</dd>
    </dl>

    <p class="text-body-secondary small">Lab 3 does not save registrations yet. Saving to MySQL is added in Lab 4.</p>
    <a class="btn btn-outline-primary" href="{{ route('home') }}">Back to events</a>
@endsection
