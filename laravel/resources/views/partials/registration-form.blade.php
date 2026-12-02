{{-- Registration form shared by the list page and the detail page. --}}
@php($chosenEvent = old('event_id', $selectedEventId))
<section id="register" class="mb-5" aria-labelledby="register-heading">
    <h2 id="register-heading" class="mb-3">Register for an Event</h2>

    @if ($errors->any())
        <div id="error-summary" class="alert alert-danger" role="alert" tabindex="-1">
            <h3 class="h6">Please fix the following:</h3>
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('registrations.store') }}" class="row g-3" novalidate>
        @csrf
        <div class="col-12 col-md-6">
            <label for="name" class="form-label">Full name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100" required
                   class="form-control @error('name') is-invalid @enderror"
                   @error('name') aria-describedby="name-error" aria-invalid="true" @enderror>
            @error('name')<div id="name-error" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-6">
            <label for="email" class="form-label">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required
                   class="form-control @error('email') is-invalid @enderror"
                   @error('email') aria-describedby="email-error" aria-invalid="true" @enderror>
            @error('email')<div id="email-error" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-6">
            <label for="event_id" class="form-label">Event</label>
            <select id="event_id" name="event_id" required
                    class="form-select @error('event_id') is-invalid @enderror"
                    @error('event_id') aria-describedby="event-error" aria-invalid="true" @enderror>
                <option value="">Choose an event...</option>
                @foreach ($events as $option)
                    <option value="{{ $option->id }}" @selected((string) $chosenEvent === (string) $option->id)>{{ $option->title }}{{ $option->remaining_capacity < 1 ? ' (full)' : '' }}</option>
                @endforeach
            </select>
            @error('event_id')<div id="event-error" class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <fieldset class="col-12 col-md-6">
            <legend class="form-label fs-6">Attendance mode</legend>
            @foreach (['in_person' => 'In person', 'online' => 'Online'] as $value => $label)
                <div class="form-check">
                    <input class="form-check-input @error('attendance_mode') is-invalid @enderror" type="radio"
                           name="attendance_mode" id="mode_{{ $value }}" value="{{ $value }}" required
                           @checked(old('attendance_mode') === $value)>
                    <label class="form-check-label" for="mode_{{ $value }}">{{ $label }}</label>
                </div>
            @endforeach
            @error('attendance_mode')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </fieldset>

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
</section>
