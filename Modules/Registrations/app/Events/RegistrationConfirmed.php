<?php

namespace Modules\Registrations\Events;

use Modules\Registrations\Models\Registration;

class RegistrationConfirmed
{
    public function __construct(
        public Registration $registration
    ) {}
}
