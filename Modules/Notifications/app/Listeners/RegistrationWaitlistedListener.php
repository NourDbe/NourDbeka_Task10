<?php

namespace Modules\Notifications\Listeners;

use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\RegistrationWaitlisted;

class RegistrationWaitlistedListener
{
    public function handle(RegistrationWaitlisted $event): void
    {
        $registration = $event->registration->loadMissing('event', 'user');

        $registration->user->notify(
            new RegistrationActivityNotification(
                'registration_waitlisted',
                'You have been added to the waiting list for ' . $registration->event->title,
                $registration
            )
        );
    }
}
