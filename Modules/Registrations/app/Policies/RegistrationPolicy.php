<?php

namespace Modules\Registrations\Policies;

use App\Models\User;
use Modules\Registrations\Models\Registration;

class RegistrationPolicy
{
    public function checkIn(User $user, Registration $registration): bool
    {
        return (int) $registration->event->organizer_id === (int) $user->id;
    }
}
