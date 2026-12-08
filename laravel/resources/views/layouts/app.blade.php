<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Campus Events Portal') | Campus Events Portal</title>
    {{-- Bootstrap 5.3.8 from the official CDN, loaded before our own CSS (same as Lab 2). --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet">
    {{-- Lab 5: our JavaScript modules, bundled by Vite (type="module", deferred). --}}
    @vite('resources/js/app.js')
    @stack('head')
</head>
<body>
    <a class="visually-hidden-focusable" href="#main">Skip to main content</a>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark brand-nav" aria-label="Main navigation">
            <div class="container">
                <a class="navbar-brand" href="{{ route('home') }}">Campus Events Portal</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                        aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Events</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#about">About</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#featured">Featured Events</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#schedule">Schedule</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#register">Register</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('explorer') }}">Explorer</a></li>
                        @auth
                            @if (auth()->user()->isOrganizer())
                                <li class="nav-item"><a class="nav-link" href="{{ route('organizer.events.index') }}">My events</a></li>
                            @else
                                <li class="nav-item"><a class="nav-link" href="{{ route('my.registrations') }}">My registrations</a></li>
                            @endif
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-link nav-link">Log out ({{ auth()->user()->name }})</button>
                                </form>
                            </li>
                        @else
                            <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                        @endauth
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main id="main" class="container py-4">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="py-3 mt-4">
        <div class="container small text-body-secondary">
            SSW3308 Campus Events Portal &middot; fictional events for coursework only
        </div>
    </footer>

    {{-- Bootstrap JS bundle, loaded once. --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
