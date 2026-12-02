@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <h1>Sorry, we could not find that page</h1>
    <p class="lead">The event or page you asked for does not exist or is no longer available.</p>
    <a class="btn btn-primary" href="{{ route('home') }}">Back to all events</a>
@endsection
