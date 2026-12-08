{{-- Registration form shared by the list page and the detail page.
     Lab 7: only a logged-in student sees the form; name and email come from the account.
     Everything works as a normal POST form; resources/js/modules/registration-form.js
     only adds hints, counters, the conditional section and live seat checks. --}}
@php($chosenEvent = old('event_id', $selectedEventId))
@php($simulate = app()->environment('local') && in_array(request('simulate'), \App\Http\Controllers\AvailabilityController::SIMULATIONS, true) ? request('simulate') : '')
<section id="register" class="mb-5" aria-labelledby="register-heading">
    <h2 id="register-heading" class="mb-3">Register for an Event</h2>

    @guest
        <div class="alert alert-info" data-login-required>
            Please <a href="{{ route('login') }}">log in with your student account</a> to register.
        </div>
    @endguest
    @auth
    @if (auth()->user()->isOrganizer())
        <div class="alert alert-secondary" data-organizer-note>Organizer accounts cannot register for events. Log in as a student to register.</div>
    @else
    @if ($errors->any())
        <div id="error-summary" class="alert alert-danger" role="alert" tabindex="-1" data-error-summary>
            <h3 class="h6">Please fix the following:</h3>
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('registrations.store') }}" class="row g-3" data-registration-form
          data-availability-url="{{ url('/events/__ID__/availability') }}"
          data-simulate="{{ $simulate }}">
        @csrf
        <div class="col-12">
            <p class="mb-0" data-registering-as>Registering as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
                Name and email come from your account.</p>
        </div>

        <div class="col-12 col-md-6">
            <label for="event_id" class="form-label">Event</label>
            <select id="event_id" name="event_id" required data-availability-select
                    class="form-select @error('event_id') is-invalid @enderror"
                    aria-describedby="availability-status @error('event_id') event-error @enderror"
                    @error('event_id') aria-invalid="true" @enderror>
                <option value="">Choose an event...</option>
                @foreach ($formEvents as $option)
                    <option value="{{ $option->id }}" @selected((string) $chosenEvent === (string) $option->id)>{{ $option->title }}{{ $option->remaining_capacity < 1 ? ' (full)' : '' }}</option>
                @endforeach
            </select>
            <div id="availability-status" class="form-text" role="status" aria-live="polite" data-availability-status></div>
            @error('event_id')<div id="event-error" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <fieldset class="col-12 col-md-6">
            <legend class="form-label fs-6">Attendance mode</legend>
            @foreach (['in_person' => 'In person', 'online' => 'Online'] as $value => $label)
                <div class="form-check">
                    <input class="form-check-input @error('attendance_mode') is-invalid @enderror" type="radio"
                           name="attendance_mode" id="mode_{{ $value }}" value="{{ $value }}" required
                           data-attendance-mode @checked(old('attendance_mode') === $value)>
                    <label class="form-check-label" for="mode_{{ $value }}">{{ $label }}</label>
                </div>
            @endforeach
            @error('attendance_mode')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </fieldset>

        {{-- Shown only for "In person" when JavaScript runs; always visible without JavaScript. --}}
        <div class="col-12" data-attendance-details="in_person">
            <label for="accessibility_needs" class="form-label">In person: accessibility or dietary needs (optional)</label>
            <textarea id="accessibility_needs" name="accessibility_needs" rows="2" maxlength="300"
                      data-char-count="needs-count"
                      class="form-control @error('accessibility_needs') is-invalid @enderror"
                      aria-describedby="needs-count">{{ old('accessibility_needs') }}</textarea>
            <div id="needs-count" class="form-text" data-char-count-output>Up to 300 characters.</div>
            @error('accessibility_needs')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12" data-attendance-details="online">
            <p class="form-text mb-0">Online: the joining link will be sent to your email address before the event.</p>
        </div>

        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" id="terms"
                       name="terms" value="1" required @checked(old('terms'))>
                <label class="form-check-label" for="terms">I agree to the event terms and conditions.</label>
                @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="col-12">
            <button type="submit" class="btn btn-primary">Register</button>
        </div>
    </form>
    @endif
    @endauth
</section>
