<x-layouts.app>
    <x-slot:title>الفعاليات القادمة</x-slot:title>

    <x-slot:actions>
        @organizer
            <a href="{{ route('events.create') }}">إنشاء فعالية</a>
        @endorganizer
    </x-slot:actions>

    <section class="container">
        <x-page-header
            title="اكتشف الفعاليات"
            description="تعرّف على الفعاليات القادمة وانضم إلى مجتمع لمّة."
        />

        <form method="GET" action="{{ route('events.index') }}">
            <label for="city">المدينة</label>
            <input
                id="city"
                type="text"
                name="city"
                value="{{ request('city') }}"
                placeholder="مثلاً: دمشق"
            >

            <label for="type">نوع الفعالية</label>
            <select id="type" name="type">
                <option value="">كل الأنواع</option>
                <option value="in_person" @selected(request('type') === 'in_person')>حضورية</option>
                <option value="online" @selected(request('type') === 'online')>أونلاين</option>
                <option value="hybrid" @selected(request('type') === 'hybrid')>هجينة</option>
            </select>

            <label for="date">التاريخ</label>
            <input
                id="date"
                type="date"
                name="date"
                value="{{ request('date') }}"
            >

            <button type="submit">بحث</button>
            <a href="{{ route('events.index') }}">إعادة ضبط</a>
        </form>

        @forelse ($events as $event)
            <x-event-card
                :title="$event->title"
                :city="$event->city"
                :date="$event->starts_at"
                :type="$event->type->value"
                :url="route('events.show', $event)"
            >
                <p>{{ Str::limit($event->description, 150) }}</p>

                <p>
                    المنظّم:
                    {{ $event->organizer?->name ?? 'غير محدد' }}
                </p>

                <p>
                    الحالة:
                    <x-status-badge :status="$event->status->value" />
                </p>

                <p>
                    وقت الفعالية:
                    @datetime($event->starts_at)
                </p>
            </x-event-card>
        @empty
            <x-empty-state
                title="لا توجد فعاليات حالياً"
                description="جرّب تغيير خيارات البحث أو العودة لاحقاً."
            />
        @endforelse

        {{ $events->links() }}
    </section>
</x-layouts.app>
