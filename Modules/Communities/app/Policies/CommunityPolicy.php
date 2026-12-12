<?php

namespace Modules\Communities\Policies;

use App\Models\User;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Enums\MembershipStatus;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\Membership;

class CommunityPolicy
{
    public function update(User $user, Community $community): bool
    {
        return Membership::where('community_id', $community->id)
            ->where('user_id', $user->id)
            ->where('role', MembershipRole::ORGANIZER->value)
            ->where('status', MembershipStatus::APPROVED->value)
            ->exists();
    }

    public function delete(User $user, Community $community): bool
    {
        return $this->update($user, $community);
    }

    public function manageMembers(User $user, Community $community): bool
    {
        return $this->update($user, $community);
    }

    public function view(?User $user, Community $community): bool
{
    if (! $community->is_private) {
        return true;
    }

    if (! $user) {
        return false;
    }

    return Membership::where('community_id', $community->id)
        ->where('user_id', $user->id)
        ->where('status', MembershipStatus::APPROVED->value)
        ->exists();
}
}
