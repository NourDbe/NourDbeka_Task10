<?php

namespace Modules\Communities\Tests\Unit;

use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Modules\Communities\Services\MembershipService;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    private MembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(MembershipService::class);
    }

    private function createCommunityWithOrganizer(): array
    {
        $organizer = User::factory()->create();

        $community = Community::create([
            'created_by' => $organizer->id,
            'name' => 'Laravel Developers',
            'slug' => 'laravel-' . uniqid(),
            'city' => 'Damascus',
        ]);

        Membership::create([
            'community_id' => $community->id,
            'user_id' => $organizer->id,
            'role' => MembershipRole::ORGANIZER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        return [$community, $organizer];
    }

    private function createPendingMembership(Community $community): Membership
    {
        return Membership::create([
            'community_id' => $community->id,
            'user_id' => User::factory()->create()->id,
            'role' => MembershipRole::MEMBER,
            'status' => MembershipStatus::PENDING,
        ]);
    }

    public function test_organizer_can_approve_pending_membership(): void
    {
        [$community, $organizer] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);

        $result = $this->service->approve($membership, $organizer);

        $this->assertSame(MembershipStatus::APPROVED, $result->status);
        $this->assertEquals($organizer->id, $result->approved_by);
        $this->assertNotNull($result->joined_at);
    }

    public function test_organizer_can_reject_pending_membership(): void
    {
        [$community, $organizer] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);

        $result = $this->service->reject($membership, $organizer);

        $this->assertSame(MembershipStatus::REJECTED, $result->status);
        $this->assertEquals($organizer->id, $result->approved_by);
        $this->assertNull($result->joined_at);
    }

    public function test_non_organizer_cannot_approve_membership(): void
    {
        [$community] = $this->createCommunityWithOrganizer();
        $member = User::factory()->create();
        $membership = $this->createPendingMembership($community);

        $this->expectException(DomainException::class);

        $this->service->approve($membership, $member);
    }

    public function test_member_can_leave_community(): void
    {
        [$community] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);

        $membership->update([
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $this->service->leave($membership, $membership->user);

        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => MembershipStatus::LEFT->value,
            'joined_at' => null,
        ]);
    }

    public function test_member_cannot_leave_another_users_membership(): void
    {
        [$community] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);
        $anotherUser = User::factory()->create();

        $this->expectException(DomainException::class);

        $this->service->leave($membership, $anotherUser);
    }

    public function test_organizer_can_ban_member(): void
    {
        [$community, $organizer] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);

        $result = $this->service->ban($membership, $organizer);

        $this->assertSame(MembershipStatus::BANNED, $result->status);
        $this->assertEquals($organizer->id, $result->approved_by);
    }

    public function test_organizer_cannot_ban_another_organizer(): void
    {
        [$community, $organizer] = $this->createCommunityWithOrganizer();

        $anotherOrganizer = User::factory()->create();

        $membership = Membership::create([
            'community_id' => $community->id,
            'user_id' => $anotherOrganizer->id,
            'role' => MembershipRole::ORGANIZER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $this->expectException(DomainException::class);

        $this->service->ban($membership, $organizer);
    }

    public function test_membership_cannot_be_approved_twice(): void
    {
        [$community, $organizer] = $this->createCommunityWithOrganizer();
        $membership = $this->createPendingMembership($community);

        $this->service->approve($membership, $organizer);

        $this->expectException(DomainException::class);

        $this->service->approve($membership, $organizer);
    }
    public function test_member_can_request_to_rejoin_after_leaving(): void
{
    [$community] = $this->createCommunityWithOrganizer();

    $membership = $this->createPendingMembership($community);

    $membership->update([
        'status' => MembershipStatus::LEFT,
        'joined_at' => null,
    ]);

    $service = app(
        \Modules\Communities\Services\CommunityService::class
    );

    $result = $service->requestToJoin(
        $community,
        $membership->user_id
    );

    $this->assertSame(
        MembershipStatus::PENDING,
        $result->status
    );

    $this->assertNull($result->approved_by);
    $this->assertNull($result->joined_at);
}
public function test_banned_member_cannot_rejoin_automatically(): void
{
    [$community] = $this->createCommunityWithOrganizer();

    $membership = $this->createPendingMembership($community);

    $membership->update([
        'status' => MembershipStatus::BANNED,
    ]);

    $service = app(
        \Modules\Communities\Services\CommunityService::class
    );

    $result = $service->requestToJoin(
        $community,
        $membership->user_id
    );

    $this->assertSame(
        MembershipStatus::BANNED,
        $result->status
    );
}
}
