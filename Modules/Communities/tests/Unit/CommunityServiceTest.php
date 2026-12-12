<?php

namespace Modules\Communities\Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Modules\Communities\Services\CommunityService;
use Tests\TestCase;

class CommunityServiceTest extends TestCase
{
    use RefreshDatabase;

    private CommunityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(CommunityService::class);
    }

    public function test_create_community_adds_creator_as_organizer(): void
    {
        $user = User::factory()->create();

        $community = $this->service->create([
            'name' => 'Laravel Developers',
            'city' => 'Damascus',
            'description' => 'Laravel community',
            'is_private' => false,
        ], $user->id);

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'created_by' => $user->id,
            'name' => 'Laravel Developers',
        ]);

        $this->assertDatabaseHas('memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::ORGANIZER->value,
            'status' => MembershipStatus::APPROVED->value,
        ]);
    }

    public function test_user_can_request_to_join_community(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $community = $this->createCommunity($creator);

        $membership = $this->service->requestToJoin(
            $community,
            $user->id
        );

        $this->assertEquals(
            MembershipStatus::PENDING,
            $membership->status
        );
    }

    public function test_user_can_be_approved_by_organizer(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $community = $this->createCommunity($creator);

        $membership = Membership::create([
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER,
            'status' => MembershipStatus::PENDING,
        ]);

        $approved = $this->service->approveMembership(
            $membership,
            $creator->id
        );

        $this->assertEquals(
            MembershipStatus::APPROVED,
            $approved->status
        );

        $this->assertEquals($creator->id, $approved->approved_by);
        $this->assertNotNull($approved->joined_at);
    }

    private function createCommunity(User $creator): Community
    {
        return Community::create([
            'created_by' => $creator->id,
            'name' => 'Test Community',
            'slug' => 'test-' . uniqid(),
            'city' => 'Damascus',
        ]);
    }
}
