<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Carbon;
use Modules\Communities\Models\Community;
use Modules\Communities\Policies\CommunityPolicy;
use Modules\Events\Models\Event;
use Modules\Events\Policies\EventPolicy;


class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Community::class, CommunityPolicy::class);

        Blade::directive('datetime', function ($expression) {
            return "<?php echo e(\\Illuminate\\Support\\Carbon::parse($expression)->setTimezone('Asia/Damascus')->format('Y-m-d H:i')); ?>";
        });

        Blade::directive('seats', function ($expression) {
            return "<?php echo e(($expression)->capacity ?? 'غير محدد'); ?>";
        });

        Blade::directive('eventStatus', function ($expression) {
            return "<?php echo e(($expression)->status?->value ?? ($expression)->status ?? 'غير محدد'); ?>";
        });

        Blade::if('organizer', function () {
            return auth()->check()
                && auth()->user()->can('create', \Modules\Events\Models\Event::class);
        });
        Gate::policy(Event::class, EventPolicy::class);
    }
}
