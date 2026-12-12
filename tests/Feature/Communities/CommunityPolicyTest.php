<?php

namespace Tests\Feature\Communities;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Tests\TestCase;

class CommunityPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunity(User $creator): Community
    {
        return Community::create([
            'created_by' => $creator->id,
            'name' => 'Laravel Community',
            'slug' => 'laravel-community-' . uniqid(),
            'city' => 'Damascus',
        ]);
    }

    public function test_organizer_can_update_community(): void
    {
        $organizer = User::factory()->create();
        $community = $this->createCommunity($organizer);

        Membership::create([
            'community_id' => $community->id,
            'user_id' => $organizer->id,
            'role' => MembershipRole::ORGANIZER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $this->assertTrue(
            Gate::forUser($organizer)->allows('update', $community)
        );
    }

    public function test_regular_member_cannot_update_community(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $community = $this->createCommunity($creator);

        Membership::create([
            'community_id' => $community->id,
            'user_id' => $member->id,
            'role' => MembershipRole::MEMBER,
            'status' => MembershipStatus::APPROVED,
            'joined_at' => now(),
        ]);

        $this->assertFalse(
            Gate::forUser($member)->allows('update', $community)
        );
    }

    public function test_non_member_cannot_view_private_community(): void
    {
        $creator = User::factory()->create();
        $visitor = User::factory()->create();

        $community = $this->createCommunity($creator);
        $community->update(['is_private' => true]);

        $this->assertFalse(
            Gate::forUser($visitor)->allows('view', $community)
        );
    }
}
