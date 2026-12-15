<?php

namespace Modules\Notifications\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Registrations\Events\RegistrationCancelled;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\RegistrationWaitlisted;
use Modules\Registrations\Events\WaitlistPromoted;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        RegistrationConfirmed::class => [],
        RegistrationWaitlisted::class => [],
        RegistrationCancelled::class => [],
        WaitlistPromoted::class => [],
    ];

    protected function configureEmailVerification(): void {}
}
