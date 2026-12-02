@if ($errors->any())
    <div id="error-summary" class="alert alert-danger" role="alert" tabindex="-1">
        <h2 class="h6">Please fix the following:</h2>
        <ul class="mb-0">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

@csrf
<div class="row g-3">
    <div class="col-12">
        <label for="title" class="form-label">Title</label>
        <input type="text" id="title" name="title" maxlength="150" required
               value="{{ old('title', $event->title) }}" class="form-control @error('title') is-invalid @enderror">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="2000" required
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $event->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="starts_at" class="form-label">Starts at</label>
        <input type="datetime-local" id="starts_at" name="starts_at" required
               value="{{ old('starts_at', optional($event->starts_at)->format('Y-m-d\TH:i')) }}"
               class="form-control @error('starts_at') is-invalid @enderror">
        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="venue" class="form-label">Venue</label>
        <input type="text" id="venue" name="venue" maxlength="150" required
               value="{{ old('venue', $event->venue) }}" class="form-control @error('venue') is-invalid @enderror">
        @error('venue')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="category" class="form-label">Category</label>
        <select id="category" name="category" required class="form-select @error('category') is-invalid @enderror">
            @foreach (\App\Models\Event::CATEGORIES as $category)
                <option value="{{ $category }}" @selected(old('category', $event->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>
        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="capacity" class="form-label">Capacity</label>
        <input type="number" id="capacity" name="capacity" min="1" max="5000" required
               value="{{ old('capacity', $event->capacity) }}" class="form-control @error('capacity') is-invalid @enderror">
        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" required class="form-select @error('status') is-invalid @enderror">
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $event->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
