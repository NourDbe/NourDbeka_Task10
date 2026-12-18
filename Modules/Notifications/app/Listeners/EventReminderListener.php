<?php

namespace Modules\Notifications\Listeners;

use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\EventReminderRequested;

class EventReminderListener
{
    public function handle(EventReminderRequested $event): void
    {
        $registration = $event->registration->loadMissing('event', 'user');

        $registration->user->notify(
            new RegistrationActivityNotification(
                'event_reminder',
                'Reminder: ' . $registration->event->title . ' starts in approximately 24 hours.',
                $registration
            )
        );
    }
}
