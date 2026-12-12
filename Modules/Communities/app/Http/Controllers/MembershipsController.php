<?php

namespace Modules\Communities\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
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

    public function join(Community $community): JsonResponse
    {
        $membership = $this->communityService->requestToJoin(
            $community,
            (int) auth()->id()
        );

        return response()->json([
            'message' => 'Membership request submitted successfully.',
            'data' => $membership,
        ], 201);
    }

    public function approve(
        Community $community,
        Membership $membership
    ): JsonResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $membership = $this->membershipService->approve(
            $membership,
            auth()->user()
        );

        return response()->json([
            'message' => 'Membership approved successfully.',
            'data' => $membership,
        ]);
    }

    public function reject(
        Community $community,
        Membership $membership
    ): JsonResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $membership = $this->membershipService->reject(
            $membership,
            auth()->user()
        );

        return response()->json([
            'message' => 'Membership rejected successfully.',
            'data' => $membership,
        ]);
    }

    public function leave(Community $community): JsonResponse
    {
        $membership = $community->memberships()
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->membershipService->leave(
            $membership,
            auth()->user()
        );

        return response()->json([
            'message' => 'You have left the community successfully.',
        ]);
    }

    public function ban(
        Community $community,
        Membership $membership
    ): JsonResponse {
        $this->ensureMembershipBelongsToCommunity($community, $membership);

        Gate::authorize('manageMembers', $community);

        $membership = $this->membershipService->ban(
            $membership,
            auth()->user()
        );

        return response()->json([
            'message' => 'Member banned successfully.',
            'data' => $membership,
        ]);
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
