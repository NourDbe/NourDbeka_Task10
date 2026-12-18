<?php

namespace Modules\Communities\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;
use Modules\Communities\Contracts\CommunityMembershipChecker;

class MembershipService implements CommunityMembershipChecker
{
    public function approve(
        Membership $membership,
        User $organizer
    ): Membership {
        return DB::transaction(function () use ($membership, $organizer) {
            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            $this->ensureOrganizer($membership->community, $organizer);

            $this->ensurePending($membership);

            $membership->update([
                'status' => MembershipStatus::APPROVED,
                'approved_by' => $organizer->id,
                'joined_at' => now(),
            ]);

            return $membership->refresh();
        });
    }

    public function reject(
        Membership $membership,
        User $organizer
    ): Membership {
        return DB::transaction(function () use ($membership, $organizer) {
            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            $this->ensureOrganizer($membership->community, $organizer);

            $this->ensurePending($membership);

            $membership->update([
                'status' => MembershipStatus::REJECTED,
                'approved_by' => $organizer->id,
                'joined_at' => null,
            ]);

            return $membership->refresh();
        });
    }

    public function leave(
        Membership $membership,
        User $user
    ): void {
        DB::transaction(function () use ($membership, $user) {
            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            if ($membership->user_id !== $user->id) {
                throw new DomainException(
                    'You cannot leave another user membership.'
                );
            }

            if ($membership->role === MembershipRole::ORGANIZER) {
                throw new DomainException(
                    'The organizer cannot leave the community.'
                );
            }

            if (! in_array($membership->status, [
                MembershipStatus::APPROVED,
                MembershipStatus::PENDING,
            ], true)) {
                throw new DomainException(
                    'This membership cannot be left in its current status.'
                );
            }

            $membership->update([
                'status' => MembershipStatus::LEFT,
                'joined_at' => null,
            ]);
        });
    }

    public function ban(
        Membership $membership,
        User $organizer
    ): Membership {
        return DB::transaction(function () use ($membership, $organizer) {
            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            $this->ensureOrganizer($membership->community, $organizer);

            if ($membership->role === MembershipRole::ORGANIZER) {
                throw new DomainException(
                    'An organizer cannot be banned.'
                );
            }

            if ($membership->status === MembershipStatus::BANNED) {
                throw new DomainException(
                    'This member is already banned.'
                );
            }

            $membership->update([
                'status' => MembershipStatus::BANNED,
                'approved_by' => $organizer->id,
                'joined_at' => null,
            ]);

            return $membership->refresh();
        });
    }

    private function ensurePending(Membership $membership): void
    {
        if ($membership->status !== MembershipStatus::PENDING) {
            throw new DomainException(
                'Only pending memberships can be processed.'
            );
        }
    }

    private function ensureOrganizer(
        Community $community,
        User $user
    ): void {
        $isOrganizer = $community->memberships()
            ->where('user_id', $user->id)
            ->where('role', MembershipRole::ORGANIZER->value)
            ->where('status', MembershipStatus::APPROVED->value)
            ->exists();

        if (! $isOrganizer) {
            throw new DomainException(
                'Only community organizers can perform this action.'
            );
        }
    }
    public function isApprovedMember(
    int $communityId,
    int $userId
): bool {
    return Membership::query()
        ->where('community_id', $communityId)
        ->where('user_id', $userId)
        ->where('status', MembershipStatus::APPROVED->value)
        ->exists();
}
}
