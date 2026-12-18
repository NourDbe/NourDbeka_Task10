<x-layouts.app>
    <x-slot:title>إدارة الحضور</x-slot:title>

    <section class="container">
        <x-page-header
            title="المسجلون في الفعالية"
            :description="$event->title"
        />

        <p class="mb-4">
            إجمالي المسجلين: {{ $attendees->total() }}
        </p>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="border-b">
                        <th class="p-3">المشارك</th>
                        <th class="p-3">البريد الإلكتروني</th>
                        <th class="p-3">الحالة</th>
                        <th class="p-3">وقت الحضور</th>
                        <th class="p-3">الإجراء</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($attendees as $registration)
                        <tr class="border-b">
                            <td class="p-3">{{ $registration->user->name }}</td>
                            <td class="p-3">{{ $registration->user->email }}</td>
                            <td class="p-3">
                                <x-status-badge :status="$registration->status->value" />
                            </td>
                            <td class="p-3">
                                @if ($registration->checked_in_at)
                                    @datetime($registration->checked_in_at)
                                @else
                                    —
                                @endif
                            </td>
                            <td class="p-3">
                                @if ($registration->status === \Modules\Registrations\Enums\RegistrationStatus::CONFIRMED)
                                    <form method="POST"
                                          action="{{ route('registrations.check-in', $registration) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-2 rounded bg-green-600 text-white">
                                            تسجيل الحضور
                                        </button>
                                    </form>
                                @elseif ($registration->status === \Modules\Registrations\Enums\RegistrationStatus::ATTENDED)
                                    تم الحضور
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-4 text-center">
                                لا يوجد مسجلون حالياً.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $attendees->links() }}
    </section>
</x-layouts.app>
