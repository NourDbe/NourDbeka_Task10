<?php

namespace Modules\Registrations\Events;

use Modules\Registrations\Models\Registration;

class RegistrationWaitlisted
{
    public function __construct(
        public Registration $registration
    ) {}
}
