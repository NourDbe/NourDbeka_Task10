<?php

namespace Modules\Registrations\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class RegistrationsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Registrations';

    protected string $nameLower = 'registrations';

    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
