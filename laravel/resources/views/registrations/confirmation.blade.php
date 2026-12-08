@extends('layouts.app')

@section('title', 'Registration confirmed')

@section('content')
    <div class="alert alert-success" role="status">
        <h1 class="h3">Registration confirmed</h1>
        <p class="mb-0">Thank you, {{ $registration->name }}. Your place is saved.</p>
    </div>

    <dl class="row">
        <dt class="col-sm-3">Reference</dt>
        <dd class="col-sm-9">#{{ $registration->id }}</dd>
        <dt class="col-sm-3">Name</dt>
        <dd class="col-sm-9">{{ $registration->name }}</dd>
        <dt class="col-sm-3">Email</dt>
        <dd class="col-sm-9">{{ $registration->email }}</dd>
        <dt class="col-sm-3">Event</dt>
        <dd class="col-sm-9">{{ $registration->event->title }}</dd>
        <dt class="col-sm-3">Attendance</dt>
        <dd class="col-sm-9">{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</dd>
    </dl>

    <a class="btn btn-outline-primary" href="{{ route('home') }}">Back to events</a>
    <a class="btn btn-link" href="{{ route('my.registrations') }}">My registrations</a>
@endsection
