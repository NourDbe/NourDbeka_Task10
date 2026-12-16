<x-layouts.app>
    <x-slot:title>المجتمعات</x-slot:title>

    <x-slot:actions>
        @auth
            <a href="{{ route('communities.create') }}">إنشاء مجتمع</a>
        @endauth
    </x-slot:actions>

    <section class="container">
        <x-page-header
            title="اكتشف المجتمعات"
            description="انضم إلى مجتمعات تشاركك اهتماماتك."
        />

        @forelse ($communities as $community)
            <x-event-card
                :title="$community->name"
                :city="$community->city"
                date="$community->created_at"
                type="community"
                :url="route('communities.show', $community)"
            >
                <p>{{ $community->description }}</p>

                <x-status-badge
                    :status="$community->is_private ? 'pending' : 'published'"
                />

                <p>
                    {{ $community->is_private ? 'مجتمع خاص' : 'مجتمع عام' }}
                </p>
            </x-event-card>
        @empty
            <x-empty-state
                title="لا توجد مجتمعات حالياً"
                description="كن أول من ينشئ مجتمعاً جديداً."
            />
        @endforelse

        {{ $communities->links() }}
    </section>
</x-layouts.app>
