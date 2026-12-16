<x-layouts.app>
    <x-slot:title>{{ $community->name }}</x-slot:title>

    <section class="container">

        @if (session('success'))
            <x-alert type="success" :message="session('success')" />
        @endif

        @if ($errors->has('membership'))
            <x-alert type="danger" :message="$errors->first('membership')" />
        @endif

        <x-page-header
            :title="$community->name"
            :description="$community->description"
        />

        <p>المدينة: {{ $community->city }}</p>
        <p>أنشأه: {{ $community->creator->name }}</p>
        <p>
            الخصوصية:
            {{ $community->is_private ? 'خاص' : 'عام' }}
        </p>

        <hr>

        <h2>العضوية</h2>

        @guest
            <p>سجّل الدخول حتى تتمكن من الانضمام إلى المجتمع.</p>
        @else
            @if (!$currentMembership)
                <form method="POST" action="{{ route('communities.join', $community) }}">
                    @csrf
                    <button type="submit">طلب الانضمام</button>
                </form>

            @elseif ($currentMembership->status->value === 'pending')
                <x-status-badge status="pending" />
                <p>طلب انضمامك قيد المراجعة.</p>

            @elseif ($currentMembership->status->value === 'approved')
                <x-status-badge status="confirmed" />

                @if ($currentMembership->role->value !== 'organizer')
                    <form method="POST" action="{{ route('communities.leave', $community) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">مغادرة المجتمع</button>
                    </form>
                @else
                    <p>أنت منظّم هذا المجتمع.</p>
                @endif

            @elseif ($currentMembership->status->value === 'banned')
                <x-alert type="danger" message="لا يمكنك الانضمام إلى هذا المجتمع." />

            @else
                <p>حالة العضوية: {{ $currentMembership->status->value }}</p>
            @endif
        @endguest

        @can('manageMembers', $community)
            <hr>
            <h2>طلبات الانضمام المعلّقة</h2>

            @forelse ($pendingMemberships as $membership)
                <article>
                    <p>{{ $membership->user->name }}</p>

                    <form method="POST"
                          action="{{ route('communities.memberships.approve', [$community, $membership]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit">قبول</button>
                    </form>

                    <form method="POST"
                          action="{{ route('communities.memberships.reject', [$community, $membership]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit">رفض</button>
                    </form>
                </article>
            @empty
                <x-empty-state title="لا توجد طلبات انضمام معلّقة" />
            @endforelse
        @endcan
    </section>
</x-layouts.app>
