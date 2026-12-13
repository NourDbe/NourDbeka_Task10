<?php

namespace Modules\Communities\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Modules\Communities\Models\Community;
use Modules\Communities\Transformers\CommunityResource;
use Modules\Communities\Services\CommunityService;
use Modules\Communities\Services\MembershipService;
use Modules\Communities\Enums\MembershipStatus;



class CommunitiesController extends Controller
{
    public function index(): AnonymousResourceCollection
{
    $user = request()->user();

    $communities = Community::query()
        ->where('is_active', true)
        ->where(function ($query) use ($user) {
            // المجتمعات العامة متاحة للجميع
            $query->where('is_private', false);

            // المجتمعات الخاصة تظهر للأعضاء المعتمدين فقط
            if ($user) {
                $query->orWhereHas('memberships', function ($membershipQuery) use ($user) {
                    $membershipQuery
                        ->where('user_id', $user->id)
                        ->where('status', MembershipStatus::APPROVED->value);
                });
            }
        })
        ->with('creator')
        ->latest()
        ->paginate(12);

    return CommunityResource::collection($communities);
}

    public function show(Community $community): CommunityResource
    {
        Gate::authorize('view', $community);

        $community->load('creator');

        return new CommunityResource($community);
    }

    public function test_guest_cannot_see_private_communities_in_listing(): void
{
    $creator = User::factory()->create();

    app(CommunityService::class)->create([
        'name' => 'Secret Community',
        'city' => 'Damascus',
        'is_private' => true,
    ], (int) $creator->id);

    $response = $this->getJson('/api/v1/communities');

    $response->assertOk()
        ->assertJsonMissing([
            'name' => 'Secret Community',
        ]);
}

public function test_approved_member_can_see_private_community_in_listing(): void
{
    $creator = User::factory()->create();
    $member = User::factory()->create();

    $community = app(CommunityService::class)->create([
        'name' => 'Private Community',
        'city' => 'Damascus',
        'is_private' => true,
    ], (int) $creator->id);

    app(CommunityService::class)->requestToJoin(
        $community,
        (int) $member->id
    );

    $membership = $community->memberships()
        ->where('user_id', $member->id)
        ->firstOrFail();

    app(MembershipService::class)->approve($membership, $creator);

    $response = $this->actingAs($member)
        ->getJson('/api/v1/communities');

    $response->assertOk()
        ->assertJsonFragment([
            'name' => 'Private Community',
        ]);
}
}

