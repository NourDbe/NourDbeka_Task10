<x-communities::layouts.master>
    <main class="container">
        <h1>Communities</h1>

        @auth
            <a href="{{ route('communities.create') }}">
                Create Community
            </a>
        @endauth

        @forelse ($communities as $community)
            <article>
                <h2>
                    <a href="{{ route('communities.show', $community) }}">
                        {{ $community->name }}
                    </a>
                </h2>

                <p>{{ $community->description }}</p>
                <p>{{ $community->city }}</p>

                @if ($community->is_private)
                    <span>Private</span>
                @else
                    <span>Public</span>
                @endif
            </article>
        @empty
            <p>No communities available yet.</p>
        @endforelse

        {{ $communities->links() }}
    </main>
</x-communities::layouts.master>
