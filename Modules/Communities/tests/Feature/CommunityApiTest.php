<?php

namespace Modules\Communities\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Models\Community;
use Modules\Communities\Services\CommunityService;
use Modules\Communities\Services\MembershipService;
use Tests\TestCase;

class CommunityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_public_communities(): void
    {
        $creator = User::factory()->create();

        $community = app(CommunityService::class)->create([
            'name' => 'Public Community',
            'city' => 'Damascus',
        ], (int) $creator->id);

        $response = $this->getJson('/api/v1/communities');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $community->id)
            ->assertJsonPath('data.0.name', 'Public Community');
    }

    public function test_guest_cannot_see_private_communities_in_listing(): void
    {
        $creator = User::factory()->create();

        $privateCommunity = app(CommunityService::class)->create([
            'name' => 'Private Community',
            'city' => 'Damascus',
            'is_private' => true,
        ], (int) $creator->id);

        $response = $this->getJson('/api/v1/communities');

        $response->assertOk()
            ->assertJsonMissing([
                'id' => $privateCommunity->id,
                'name' => 'Private Community',
            ]);
    }

    public function test_guest_can_view_public_community(): void
    {
        $creator = User::factory()->create();

        $community = app(CommunityService::class)->create([
            'name' => 'Public Community',
            'city' => 'Damascus',
        ], (int) $creator->id);

        $response = $this->getJson("/api/v1/communities/{$community->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $community->id);
    }

    public function test_guest_cannot_view_private_community(): void
    {
        $creator = User::factory()->create();

        $community = app(CommunityService::class)->create([
            'name' => 'Private Community',
            'city' => 'Damascus',
            'is_private' => true,
        ], (int) $creator->id);

        $response = $this->getJson("/api/v1/communities/{$community->id}");

        $response->assertForbidden();
    }

    public function test_non_existing_community_returns_404(): void
    {
        $response = $this->getJson('/api/v1/communities/999999');

        $response->assertNotFound();
    }

    public function test_approved_member_can_view_private_community(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();

        $community = app(CommunityService::class)->create([
            'name' => 'Private Community',
            'city' => 'Damascus',
            'is_private' => true,
        ], (int) $creator->id);

        app(CommunityService::class)
            ->requestToJoin($community, (int) $member->id);

        $membership = $community->memberships()
            ->where('user_id', $member->id)
            ->firstOrFail();

        app(MembershipService::class)
            ->approve($membership, $creator);

        $response = $this->actingAs($member)
            ->getJson("/api/v1/communities/{$community->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $community->id);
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

        app(CommunityService::class)
            ->requestToJoin($community, (int) $member->id);

        $membership = $community->memberships()
            ->where('user_id', $member->id)
            ->firstOrFail();

        app(MembershipService::class)
            ->approve($membership, $creator);

        $response = $this->actingAs($member)
            ->getJson('/api/v1/communities');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $community->id,
                'name' => 'Private Community',
            ]);
    }
}
