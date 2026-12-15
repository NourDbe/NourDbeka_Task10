<?php

namespace Modules\Notifications\Listeners;

use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\RegistrationConfirmed;

class RegistrationConfirmedListener
{
    public function handle(RegistrationConfirmed $event): void
    {
        $registration = $event->registration->loadMissing('event', 'user');

        $registration->user->notify(
            new RegistrationActivityNotification(
                'registration_confirmed',
                'Your registration has been confirmed for ' . $registration->event->title,
                $registration
            )
        );
    }
}
