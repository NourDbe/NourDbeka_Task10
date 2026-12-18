<?php

namespace Modules\Registrations\Events;

use Modules\Registrations\Models\Registration;

class EventReminderRequested
{
    public function __construct(
        public Registration $registration
    ) {}
}
