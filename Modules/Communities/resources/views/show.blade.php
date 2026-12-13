<x-communities::layouts.master> (x-communities::layouts.master)
<main class="container">

    @if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if ($errors->has('membership'))
    <div class="alert alert-danger">
        {{ $errors->first('membership') }}
    </div>
@endif

<h1>{{ $community->name }}</h1>

    <p>{{ $community->description }}</p>
    <p>City: {{ $community->city }}</p>
    <p>Created by: {{ $community->creator->name }}</p>

    <p>
        Privacy:
        {{ $community->is_private ? 'Private' : 'Public' }}
    </p>

    <hr>

    <h2>Membership</h2>

    @guest
        <p>Please log in to join this community.</p>
    @else
        @if (!$currentMembership)
            <form method="POST" action="{{ route('communities.join', $community) }}">
                @csrf
                <button type="submit">Request to Join</button>
            </form>

        @elseif ($currentMembership->status->value === 'pending')
            <p>Your membership request is pending.</p>

        @elseif ($currentMembership->status->value === 'approved')
            @if ($currentMembership->role->value !== 'organizer')
                <form method="POST" action="{{ route('communities.leave', $community) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Leave Community</button>
                </form>
            @else
                <p>You are the organizer.</p>
            @endif

        @elseif ($currentMembership->status->value === 'banned')
            <p>You are not allowed to join this community.</p>

        @else
            <p>Your membership status: {{ $currentMembership->status->value }}</p>
        @endif
    @endguest

    @can('manageMembers', $community)
        <hr>
        <h2>Pending Membership Requests</h2>

        @forelse ($pendingMemberships as $membership)
            <article>
                <p>{{ $membership->user->name }}</p>

                <form method="POST"
                      action="{{ route('communities.memberships.approve', [$community, $membership]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit">Approve</button>
                </form>

                <form method="POST"
                 action="{{ route('communities.memberships.reject', [$community, $membership]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit">Reject</button>
                </form>
            </article>
        @empty
            <p>No pending requests.</p>
        @endforelse
    @endcan
</main>

</x-communities::layouts.master>
