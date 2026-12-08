@extends('layouts.app')

@section('title', 'Event Explorer')

@push('head')
    {{-- Lab 6: the Vue 3 bundle is loaded only on this page. --}}
    @vite('resources/js/explorer.js')
@endpush

@section('content')
    <h1 class="mb-3">Event Explorer</h1>
    <p class="lead">Search, filter and register without reloading the page.</p>

    {{--
        Blade only passes configuration. Vue mounts on #event-explorer and owns
        everything inside it. The text below is replaced when Vue starts, so it
        is the fallback when JavaScript is off.
    --}}
    <div id="event-explorer"
         data-api-base="{{ $config['apiBase'] }}"
         data-csrf-token="{{ $config['csrfToken'] }}"
         data-categories="{{ json_encode($config['categories']) }}"
         data-user="{{ json_encode($config['user']) }}"
         data-login-url="{{ $config['loginUrl'] }}">
        <p class="alert alert-secondary">
            The explorer needs JavaScript.
            <a href="{{ route('home') }}">Use the standard event list and registration form instead.</a>
        </p>
    </div>
@endsection
