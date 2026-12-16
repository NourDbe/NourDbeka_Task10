<x-layouts.app>
    <x-slot:title>إشعاراتي</x-slot:title>

    <section class="container">
        <x-page-header
            title="إشعاراتي"
            description="تابع آخر التحديثات المتعلقة بتسجيلاتك وفعالياتك."
        />

        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif

        @forelse ($notifications as $notification)
            <article class="notification-item">
                <h3>
                    {{ $notification->data['message'] ?? 'لديك إشعار جديد' }}
                </h3>

                @if (! $notification->read_at)
                    <x-status-badge status="pending" />

                    <form method="POST"
                          action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit">تحديد كمقروء</button>
                    </form>
                @else
                    <x-status-badge status="confirmed" />
                    <p>تمت قراءة الإشعار.</p>
                @endif

                <small>
                    @datetime($notification->created_at)
                </small>

                <form method="POST"
                      action="{{ route('notifications.destroy', $notification->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">حذف</button>
                </form>
            </article>
        @empty
            <x-empty-state
                title="لا توجد إشعارات"
                description="ستظهر هنا التحديثات الجديدة المتعلقة بحسابك."
            />
        @endforelse

        {{ $notifications->links() }}
    </section>
</x-layouts.app>
