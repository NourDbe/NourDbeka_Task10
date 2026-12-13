<?php

namespace Modules\Communities\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Modules\Communities\Services\Communityservice;
use Tests\TestCase;

class MembershipFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_request_to_join_community(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();
        $community = $this->createCommunity($creator);

        $response = $this->actingAs($user)->post(
            route('communities.join', $community)
        );

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'status' => MembershipStatus::PENDING->value,
        ]);
    }

    public function test_guest_cannot_request_to_join_community(): void
{
    $creator = User::factory()->create();

    $community = app(CommunityService::class)->create([
        'name' => 'Test Community',
        'city' => 'Damascus',
    ], (int) $creator->id);

    $response = $this->postJson(
        route('communities.join', $community)
    );

    $response->assertUnauthorized();

    // يجب ألا تُنشأ عضوية للزائر
    // العضوية الوحيدة هي عضوية المنظّم
    $this->assertDatabaseCount('memberships', 1);
}

    public function test_organizer_can_approve_membership(): void
    {
        [$community, $organizer, $membership] =
            $this->createPendingMembership();

        $response = $this->actingAs($organizer)->patch(
            route('communities.memberships.approve', [
                $community,
                $membership,
            ])
        );

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::APPROVED->value,
            'approved_by' => $organizer->id,
        ]);
    }

    public function test_non_organizer_cannot_approve_membership(): void
    {
        [$community, $organizer, $membership] =
            $this->createPendingMembership();

        $member = User::factory()->create();

        $community->memberships()->create([
            'user_id' => $member->id,
            'role' => MembershipRole::MEMBER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($member)->patch(
            route('communities.memberships.approve', [
                $community,
                $membership,
            ])
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::PENDING->value,
        ]);
    }

    public function test_organizer_can_reject_membership(): void
    {
        [$community, $organizer, $membership] =
            $this->createPendingMembership();

        $response = $this->actingAs($organizer)->patch(
            route('communities.memberships.reject', [
                $community,
                $membership,
            ])
        );

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::REJECTED->value,
            'approved_by' => $organizer->id,
        ]);
    }

    public function test_member_can_leave_community(): void
    {
        [$community, $organizer, $membership] =
            $this->createPendingMembership();

        $user = $membership->user;

        $membership->update([
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete(
            route('communities.leave', $community)
        );

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::LEFT->value,
        ]);
    }

    public function test_organizer_can_ban_member(): void
    {
        [$community, $organizer, $membership] =
            $this->createPendingMembership();

        $membership->update([
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($organizer)->patch(
            route('communities.memberships.ban', [
                $community,
                $membership,
            ])
        );

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::BANNED->value,
            'approved_by' => $organizer->id,
        ]);
    }

    private function createCommunity(User $creator): Community
    {
        $community = Community::create([
            'created_by' => $creator->id,
            'name' => 'Laravel Community',
            'slug' => 'laravel-' . uniqid(),
            'city' => 'Damascus',
        ]);

        $community->memberships()->create([
            'user_id' => $creator->id,
            'role' => MembershipRole::ORGANIZER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        return $community;
    }

    private function createPendingMembership(): array
    {
        $organizer = User::factory()->create();
        $user = User::factory()->create();

        $community = $this->createCommunity($organizer);

        $membership = $community->memberships()->create([
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER,
            'status' => MembershipStatus::PENDING,
        ]);

        return [$community, $organizer, $membership];
    }
}
