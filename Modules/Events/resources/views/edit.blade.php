<x-layouts.app>
    <x-slot:title>Edit {{ $event->title }}</x-slot:title>

    <section class="container">
        <h1>Edit event</h1>

        <form method="POST"
            action="{{ route('events.update', $event) }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div>
                <label for="title">Title</label>
                <input id="title" name="title" type="text"
                    value="{{ old('title', $event->title) }}" maxlength="180" required>
                @error('title') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5">{{ old('description', $event->description) }}</textarea>
                @error('description') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="city">City</label>
                <input id="city" name="city" type="text"
                    value="{{ old('city', $event->city) }}" maxlength="100" required>
                @error('city') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="location">Location</label>
                <input id="location" name="location" type="text"
                    value="{{ old('location', $event->location) }}" maxlength="255">
                @error('location') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="meeting_url">Meeting URL</label>
                <input id="meeting_url" name="meeting_url" type="url"
                    value="{{ old('meeting_url', $event->meeting_url) }}">
                @error('meeting_url') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="type">Event type</label>
                <select id="type" name="type" required>
                    <option value="in_person" @selected(old('type', $event->type->value) === 'in_person')>In person</option>
                    <option value="online" @selected(old('type', $event->type->value) === 'online')>Online</option>
                    <option value="hybrid" @selected(old('type', $event->type->value) === 'hybrid')>Hybrid</option>
                </select>
                @error('type') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="starts_at">Starts at</label>
                <input id="starts_at" name="starts_at" type="datetime-local"
                    value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required>
                @error('starts_at') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ends_at">Ends at</label>
                <input id="ends_at" name="ends_at" type="datetime-local"
                    value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" required>
                @error('ends_at') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="registration_deadline">Registration deadline</label>
                <input id="registration_deadline" name="registration_deadline"
                    type="datetime-local"
                    value="{{ old('registration_deadline', $event->registration_deadline?->format('Y-m-d\TH:i')) }}">
                @error('registration_deadline') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="capacity">Capacity</label>
                <input id="capacity" name="capacity" type="number" min="1"
                    value="{{ old('capacity', $event->capacity) }}">
                @error('capacity') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="community_id">Community ID (optional)</label>
                <input id="community_id" name="community_id" type="number" min="1"
                    value="{{ old('community_id', $event->community_id) }}">
                @error('community_id') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <input type="hidden" name="is_private" value="0">
                <label>
                    <input type="checkbox" name="is_private" value="1"
                        @checked(old('is_private', $event->is_private))>
                    Private event
                </label>
                @error('is_private') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="cover_image">Replace cover image</label>
                <input id="cover_image" name="cover_image" type="file"
                    accept=".jpg,.jpeg,.png,.webp">
                @error('cover_image') <p>{{ $message }}</p> @enderror
            </div>

            @if ($event->cover_image)
                <p>Current cover image:</p>
                <img
                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->cover_image) }}"
                    alt="{{ $event->title }}"
                    style="max-width: 240px; height: auto;"
                >
            @endif

            <button type="submit">Save changes</button>
            <a href="{{ route('events.show', $event) }}">Cancel</a>
        </form>
    </section>
</x-layouts.app>