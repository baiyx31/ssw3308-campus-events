@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-7 col-lg-5">
            <h1 class="mb-3">Log in</h1>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert" tabindex="-1" data-error-summary>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="card card-body">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255"
                           autocomplete="username" class="form-control @error('email') is-invalid @enderror"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<div id="email-error" class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" required maxlength="255"
                           autocomplete="current-password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Log in</button>
            </form>

            @if (app()->environment('local'))
                <p class="small text-body-secondary mt-3 mb-0">
                    Demo accounts (local only, fictional): see <code>README.md</code> &rarr; "Demo accounts".
                </p>
            @endif
        </div>
    </div>
@endsection
