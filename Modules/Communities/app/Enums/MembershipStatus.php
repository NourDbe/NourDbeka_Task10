<?php

namespace Modules\Communities\Enums;

enum MembershipStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case LEFT = 'left';
    case BANNED = 'banned';
}
