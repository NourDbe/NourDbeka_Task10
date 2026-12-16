<x-layouts.app>
    <x-slot:title>تسجيلاتي</x-slot:title>

    <section class="container">
        <x-page-header
            title="الفعاليات التي سجلت بها"
            description="تابع تسجيلاتك وحالة مشاركتك في الفعاليات."
        />

        @forelse ($registrations as $registration)
            <x-event-card
                :title="$registration->event->title"
                :city="$registration->event->city"
                :date="$registration->event->starts_at"
                :type="$registration->event->type->value"
                :url="route('events.show', $registration->event)"
            >
                <p>
                    حالة التسجيل:
                    <x-status-badge :status="$registration->status->value" />
                </p>

                <p>
                    موعد الفعالية:
                    @datetime($registration->event->starts_at)
                </p>
            </x-event-card>
        @empty
            <x-empty-state
                title="لم تسجل بأي فعالية بعد"
                description="اكتشف الفعاليات القادمة وانضم إلى ما يناسب اهتماماتك."
            />
        @endforelse

        {{ $registrations->links() }}
    </section>
</x-layouts.app>
