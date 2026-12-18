<?php

namespace Modules\Notifications\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\RegistrationWaitlisted;
use Modules\Registrations\Events\RegistrationCancelled;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Events\EventReminderRequested;

use Modules\Notifications\Listeners\RegistrationConfirmedListener;
use Modules\Notifications\Listeners\RegistrationWaitlistedListener;
use Modules\Notifications\Listeners\RegistrationCancelledListener;
use Modules\Notifications\Listeners\WaitlistPromotedListener;
use Modules\Notifications\Listeners\EventReminderListener;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        RegistrationConfirmed::class => [
            RegistrationConfirmedListener::class,
        ],

        RegistrationWaitlisted::class => [
            RegistrationWaitlistedListener::class,
        ],

        RegistrationCancelled::class => [
            RegistrationCancelledListener::class,
        ],

        WaitlistPromoted::class => [
            WaitlistPromotedListener::class,
        ],

        EventReminderRequested::class => [
            EventReminderListener::class,
        ],
    ];

    protected function configureEmailVerification(): void {}
}
