<?php

namespace Modules\Registrations\Enums;

enum RegistrationStatus: string
{
    case CONFIRMED = 'confirmed';
    case WAITLISTED = 'waitlisted';
    case CANCELLED = 'cancelled';
    case ATTENDED = 'attended';
    case NO_SHOW = 'no_show';
}
