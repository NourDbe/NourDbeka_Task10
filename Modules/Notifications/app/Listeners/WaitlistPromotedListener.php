<?php

namespace Modules\Notifications\Listeners;

use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\WaitlistPromoted;

class WaitlistPromotedListener
{
    public function handle(WaitlistPromoted $event): void
    {
        $registration = $event->registration->loadMissing('event', 'user');

        $registration->user->notify(
            new RegistrationActivityNotification(
                'waitlist_promoted',
                'A place is now available! Your registration is confirmed for ' . $registration->event->title,
                $registration
            )
        );
    }
}
