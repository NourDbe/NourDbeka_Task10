<?php

namespace Modules\Communities\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;

class CommunityService
{
    public function create(array $data, int $userId): Community
    {
        return DB::transaction(function () use ($data, $userId) {
            $community = Community::create([
                'created_by' => $userId,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(6)),
                'description' => $data['description'] ?? null,
                'city' => $data['city'],
                'is_private' => $data['is_private'] ?? false,
            ]);

            Membership::create([
                'community_id' => $community->id,
                'user_id' => $userId,
                'role' => MembershipRole::ORGANIZER,
                'status' => MembershipStatus::APPROVED,
                'joined_at' => now(),
            ]);

            return $community;
        });
    }

    public function requestToJoin(Community $community, int $userId): Membership
    {
        return DB::transaction(function () use ($community, $userId) {

            // Lock the community to serialize concurrent join requests.
            $lockedCommunity = Community::query()
                ->lockForUpdate()
                ->findOrFail($community->id);

            $membership = Membership::query()
                ->where('community_id', $lockedCommunity->id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                return Membership::create([
                    'community_id' => $lockedCommunity->id,
                    'user_id' => $userId,
                    'role' => MembershipRole::MEMBER,
                    'status' => MembershipStatus::PENDING,
                ]);
            }

            if (
                $membership->status === MembershipStatus::LEFT ||
                $membership->status === MembershipStatus::REJECTED
            ) {
                $membership->update([
                    'status' => MembershipStatus::PENDING,
                    'approved_by' => null,
                    'joined_at' => null,
                ]);
            }

            return $membership->refresh();
        });
    }

    public function approveMembership(
        Membership $membership,
        int $approverId
    ): Membership {
        return DB::transaction(function () use ($membership, $approverId) {

            // Lock first, then validate the current database state.
            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            if ($membership->status !== MembershipStatus::PENDING) {
                throw new InvalidArgumentException(
                    'Only pending memberships can be approved.'
                );
            }

            $membership->update([
                'status' => MembershipStatus::APPROVED,
                'approved_by' => $approverId,
                'joined_at' => now(),
            ]);

            return $membership->refresh();
        });
    }
}
