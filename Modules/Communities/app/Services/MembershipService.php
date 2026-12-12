<?php

namespace Modules\Communities\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use DomainException;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;

class MembershipService
{
    public function approve(Membership $membership, User $organizer): Membership
    {
        $this->ensureOrganizer($membership->community, $organizer);

        if ($membership->status !== MembershipStatus::PENDING) {
            throw new DomainException('Only pending memberships can be approved.');
        }

        $membership->update([
            'status' => MembershipStatus::APPROVED,
            'approved_by' => $organizer->id,
            'joined_at' => now(),
        ]);

        return $membership->refresh();
    }

    public function reject(Membership $membership, User $organizer): Membership
    {
        $this->ensureOrganizer($membership->community, $organizer);

        if ($membership->status !== MembershipStatus::PENDING) {
            throw new DomainException('Only pending memberships can be rejected.');
        }

        $membership->update([
            'status' => MembershipStatus::REJECTED,
            'approved_by' => $organizer->id,
        ]);

        return $membership->refresh();
    }

    public function leave(Membership $membership, User $user): void
    {
        if ($membership->user_id !== $user->id) {
            throw new DomainException('You cannot leave another user membership.');
        }

        if ($membership->role === MembershipRole::ORGANIZER) {
            throw new DomainException('The organizer cannot leave the community.');
        }

        $membership->update([
            'status' => MembershipStatus::LEFT,
            'joined_at' => null,
        ]);
    }

    public function ban(Membership $membership, User $organizer): Membership
    {
        $this->ensureOrganizer($membership->community, $organizer);

        if ($membership->role === MembershipRole::ORGANIZER) {
            throw new DomainException('An organizer cannot be banned.');
        }

        $membership->update([
            'status' => MembershipStatus::BANNED,
            'approved_by' => $organizer->id,
        ]);

        return $membership->refresh();
    }

    private function ensureOrganizer(Community $community, User $user): void
    {
        $isOrganizer = $community->memberships()
            ->where('user_id', $user->id)
            ->where('role', MembershipRole::ORGANIZER->value)
            ->where('status', MembershipStatus::APPROVED->value)
            ->exists();

        if (! $isOrganizer) {
            throw new DomainException('Only community organizers can perform this action.');
        }
    }
}
