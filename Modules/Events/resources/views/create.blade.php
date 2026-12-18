<x-layouts.app>
    <x-slot:title>Create Event</x-slot:title>

    <section class="container">
        <h1>إنشاء فعالية جديدة</h1>
        <p>Enter the event details. New events are saved as drafts.</p>

        <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data">
            @csrf

            <div>
                <label for="title">Title</label>
                <input id="title" name="title" type="text"
                    value="{{ old('title') }}" maxlength="180" required>
                @error('title') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5">{{ old('description') }}</textarea>
                @error('description') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="city">City</label>
                <input id="city" name="city" type="text"
                    value="{{ old('city') }}" maxlength="100" required>
                @error('city') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="location">Location</label>
                <input id="location" name="location" type="text"
                    value="{{ old('location') }}" maxlength="255">
                @error('location') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="meeting_url">Meeting URL</label>
                <input id="meeting_url" name="meeting_url" type="url"
                    value="{{ old('meeting_url') }}">
                @error('meeting_url') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="type">Event type</label>
                <select id="type" name="type" required>
                    <option value="in_person" @selected(old('type', 'in_person') === 'in_person')>In person</option>
                    <option value="online" @selected(old('type') === 'online')>Online</option>
                    <option value="hybrid" @selected(old('type') === 'hybrid')>Hybrid</option>
                </select>
                @error('type') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="starts_at">Starts at</label>
                <input id="starts_at" name="starts_at" type="datetime-local"
                    value="{{ old('starts_at') }}" required>
                @error('starts_at') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ends_at">Ends at</label>
                <input id="ends_at" name="ends_at" type="datetime-local"
                    value="{{ old('ends_at') }}" required>
                @error('ends_at') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="registration_deadline">Registration deadline</label>
                <input id="registration_deadline" name="registration_deadline"
                    type="datetime-local" value="{{ old('registration_deadline') }}">
                @error('registration_deadline') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="capacity">Capacity</label>
                <input id="capacity" name="capacity" type="number" min="1"
                    value="{{ old('capacity') }}">
                @error('capacity') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="community_id">Community ID (optional)</label>
                <input id="community_id" name="community_id" type="number" min="1"
                    value="{{ old('community_id') }}">
                @error('community_id') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <input type="hidden" name="is_private" value="0">
                <label>
                    <input type="checkbox" name="is_private" value="1"
                        @checked(old('is_private'))>
                    Private event
                </label>
                @error('is_private') <p>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="cover_image">Cover image</label>
                <input id="cover_image" name="cover_image" type="file"
                    accept=".jpg,.jpeg,.png,.webp">
                @error('cover_image') <p>{{ $message }}</p> @enderror
            </div>

            <button type="submit">Create draft</button>
            <a href="{{ route('events.index') }}">Cancel</a>
        </form>
    </section>
</x-layouts.app>