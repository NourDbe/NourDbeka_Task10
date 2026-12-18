<x-layouts.app>
    <x-slot:title>{{ $event->title }}</x-slot:title>

    <x-slot:actions>
        @if (auth()->check() && auth()->id() === $event->organizer_id)
            <a href="{{ route('events.edit', $event) }}">Edit event</a>
        @endif
        <a href="{{ route('events.index') }}">All events</a>
    </x-slot:actions>

    <section class="container">
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        @if ($event->cover_image)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->cover_image) }}"
                alt="{{ $event->title }}"
                style="max-width: 100%; height: auto;"
            >
        @endif

        <h1>{{ $event->title }}</h1>

        <p>{{ $event->description }}</p>

        <dl>
            <dt>City</dt>
            <dd>{{ $event->city }}</dd>

            <dt>Location</dt>
            <dd>{{ $event->location ?? 'Not specified' }}</dd>

            <dt>Type</dt>
            <dd>{{ $event->type->value }}</dd>

            <dt>Status</dt>
            <dd>{{ $event->status->value }}</dd>

            <dt>Organizer</dt>
            <dd>{{ $event->organizer?->name ?? 'Unknown' }}</dd>

            <dt>Starts at</dt>
            <dd>{{ $event->starts_at?->format('Y-m-d H:i') }}</dd>

            <dt>Ends at</dt>
            <dd>{{ $event->ends_at?->format('Y-m-d H:i') }}</dd>

            <dt>Registration deadline</dt>
            <dd>{{ $event->registration_deadline?->format('Y-m-d H:i') ?? 'Not specified' }}</dd>

            <dt>Capacity</dt>
            <dd>{{ $event->capacity ?? 'Unlimited' }}</dd>

            <dt>Community</dt>
            <dd>{{ $event->community?->name ?? 'No community' }}</dd>
        </dl>

        @if ($event->meeting_url)
            <p>
                <a href="{{ $event->meeting_url }}" target="_blank" rel="noopener noreferrer">
                    Open meeting link
                </a>
            </p>
        @endif

        @if (auth()->check() && auth()->id() === $event->organizer_id)
            <p>
                <a href="{{ route('registrations.attendees', $event) }}">
                    View attendees
                </a>
            </p>

            <form method="POST" action="{{ route('events.destroy', $event) }}"
                onsubmit="return confirm('Delete this event?')">
                @csrf
                @method('DELETE')
                <button type="submit">Delete event</button>
            </form>
        @endif
    </section>
</x-layouts.app>