{{-- Lab 8: our own error page layout. Laravel's built-in error pages use inline
     <style>, which our Content-Security-Policy blocks. This page needs no
     database, no login and no Vite build, so it also works during a 500. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Campus Events Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet">
</head>
<body>
    <main id="main" class="container py-5">
        <h1>@yield('code') · @yield('title')</h1>
        <p class="lead">@yield('message')</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to all events</a>
    </main>
</body>
</html>
