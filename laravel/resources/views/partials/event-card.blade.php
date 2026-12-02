<article class="card h-100">
    <div class="card-body">
        <h3 class="card-title h5">{{ $event->title }}</h3>
        <p class="card-text">{{ $event->description }}</p>
        <p class="card-text small text-body-secondary mb-2">
            {{ $event->starts_at->format('j M Y, g:i A') }} &middot; {{ $event->venue }}
        </p>
        <span class="badge text-bg-primary">{{ $event->category }}</span>
        @if ($event->remaining_capacity > 0)
            <span class="badge text-bg-success">{{ $event->remaining_capacity }} of {{ $event->capacity }} seats left</span>
        @else
            <span class="badge text-bg-secondary">Full</span>
        @endif
    </div>
    <div class="card-footer bg-transparent border-0">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('events.show', $event) }}">
            View details<span class="visually-hidden"> for {{ $event->title }}</span>
        </a>
    </div>
</article>
