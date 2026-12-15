<?php

namespace Modules\Registrations\Events;

use Modules\Registrations\Models\Registration;

class WaitlistPromoted
{
    public function __construct(
        public Registration $registration
    ) {}
}
