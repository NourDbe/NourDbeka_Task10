<?php

namespace Modules\Registrations\Events;

use Modules\Registrations\Models\Registration;

class RegistrationCancelled
{
    public function __construct(
        public Registration $registration
    ) {}
}
