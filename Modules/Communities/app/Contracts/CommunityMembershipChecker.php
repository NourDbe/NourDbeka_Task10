<?php

namespace Modules\Communities\Contracts;

interface CommunityMembershipChecker
{
    public function isApprovedMember(
        int $communityId,
        int $userId
    ): bool;
}
