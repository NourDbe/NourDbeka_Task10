<?php

namespace Modules\Notifications\Listeners;

use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\RegistrationCancelled;

class RegistrationCancelledListener
{
    public function handle(RegistrationCancelled $event): void
    {
        $registration = $event->registration->loadMissing('event', 'user');

        $registration->user->notify(
            new RegistrationActivityNotification(
                'registration_cancelled',
                'Your registration has been cancelled for ' . $registration->event->title,
                $registration
            )
        );
    }
}
