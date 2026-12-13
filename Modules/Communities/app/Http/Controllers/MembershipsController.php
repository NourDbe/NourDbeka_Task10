<?php

namespace Modules\Communities\Http\Controllers;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Modules\Communities\Services\CommunityService;
use Modules\Communities\Services\MembershipService;

class MembershipsController extends Controller
{
    public function __construct(
        private readonly CommunityService $communityService,
        private readonly MembershipService $membershipService,
    ) {}

    public function join(Community $community): RedirectResponse
    {
        $this->communityService->requestToJoin(
            $community,
            (int) auth()->id()
        );

        return back()->with(
            'success',
            'Your membership request has been submitted.'
        );
    }

    public function approve(
        Community $community,
        Membership $membership
    ): RedirectResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $this->handleMembershipAction(function () use ($membership) {
            $this->membershipService->approve(
                $membership,
                auth()->user()
            );
        });

        return back()->with('success', 'Membership approved successfully.');
    }

    public function reject(
        Community $community,
        Membership $membership
    ): RedirectResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $this->handleMembershipAction(function () use ($membership) {
            $this->membershipService->reject(
                $membership,
                auth()->user()
            );
        });

        return back()->with('success', 'Membership rejected successfully.');
    }

    public function leave(Community $community): RedirectResponse
    {
        $membership = $community->memberships()
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->handleMembershipAction(function () use ($membership) {
            $this->membershipService->leave(
                $membership,
                auth()->user()
            );
        });

        return back()->with('success', 'You have left the community.');
    }

    public function ban(
        Community $community,
        Membership $membership
    ): RedirectResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $this->handleMembershipAction(function () use ($membership) {
            $this->membershipService->ban(
                $membership,
                auth()->user()
            );
        });

        return back()->with('success', 'Member banned successfully.');
    }

    private function handleMembershipAction(callable $action): void
    {
        try {
            $action();
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'membership' => $exception->getMessage(),
            ]);
        }
    }

    private function ensureMembershipBelongsToCommunity(
        Community $community,
        Membership $membership
    ): void {
        abort_unless(
            $membership->community_id === $community->id,
            404
        );
    }
}
