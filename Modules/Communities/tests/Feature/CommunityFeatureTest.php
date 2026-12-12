<?php

namespace Modules\Communities\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Tests\TestCase;

class CommunityFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_communities_page(): void
    {
        $response = $this->get(route('communities.index'));

        $response->assertOk();
    }

    public function test_guest_cannot_create_community(): void
{
    $response = $this->postJson(route('communities.store'), [
        'name' => 'Laravel Developers',
        'city' => 'Damascus',
    ]);

    $response->assertUnauthorized();

    $this->assertDatabaseCount('communities', 0);
}

    public function test_authenticated_user_can_create_community(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('communities.store'),
            [
                'name' => 'Laravel Developers',
                'city' => 'Damascus',
                'description' => 'Laravel community',
            ]
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('communities', [
            'created_by' => $user->id,
            'name' => 'Laravel Developers',
        ]);
    }

    public function test_user_cannot_update_another_organizers_community(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $community = $this->createCommunity($owner);

        $response = $this->actingAs($otherUser)->put(
            route('communities.update', $community),
            ['name' => 'Changed Name']
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Original Name',
        ]);
    }

    public function test_organizer_can_update_community(): void
    {
        $owner = User::factory()->create();

        $community = $this->createCommunity($owner);

        $community->memberships()->create([
            'user_id' => $owner->id,
            'role' => MembershipRole::ORGANIZER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($owner)->put(
            route('communities.update', $community),
            ['name' => 'Updated Name']
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_invalid_community_data_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('communities.store'),
            [
                'name' => '',
                'city' => '',
            ]
        );

        $response->assertSessionHasErrors(['name', 'city']);
    }

    public function test_guest_can_view_public_community(): void
{
    $creator = User::factory()->create();
    $community = $this->createCommunity($creator);

    $response = $this->get(route('communities.show', $community));

    $response->assertOk()
        ->assertSee('Original Name')
        ->assertSee('Damascus');
}

public function test_guest_cannot_view_private_community(): void
{
    $creator = User::factory()->create();

    $community = $this->createCommunity($creator);
    $community->update(['is_private' => true]);

    $response = $this->get(route('communities.show', $community));

    $response->assertForbidden();
}

public function test_approved_member_can_view_private_community(): void
{
    $creator = User::factory()->create();
    $member = User::factory()->create();

    $community = $this->createCommunity($creator);
    $community->update(['is_private' => true]);

    $community->memberships()->create([
        'user_id' => $member->id,
        'role' => MembershipRole::MEMBER,
        'status' => MembershipStatus::APPROVED,
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($member)
        ->get(route('communities.show', $community));

    $response->assertOk()
        ->assertSee('Original Name');
}

public function test_organizer_can_see_pending_membership_requests(): void
{
    $organizer = User::factory()->create();
    $pendingUser = User::factory()->create();

    $community = $this->createCommunity($organizer);

    $community->memberships()->create([
        'user_id' => $organizer->id,
        'role' => MembershipRole::ORGANIZER,
        'status' => MembershipStatus::APPROVED,
        'joined_at' => now(),
    ]);

    $community->memberships()->create([
        'user_id' => $pendingUser->id,
        'role' => MembershipRole::MEMBER,
        'status' => MembershipStatus::PENDING,
    ]);

    $response = $this->actingAs($organizer)
        ->get(route('communities.show', $community));

    $response->assertOk()
        ->assertSee('Pending Membership Requests')
        ->assertSee($pendingUser->name)
        ->assertSee('Approve')
        ->assertSee('Reject');
}

    private function createCommunity(User $creator): Community
    {
        return Community::create([
            'created_by' => $creator->id,
            'name' => 'Original Name',
            'slug' => 'original-' . uniqid(),
            'city' => 'Damascus',
        ]);
    }
}
