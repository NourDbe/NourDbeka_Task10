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
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Policies\RegistrationPolicy;
use Modules\Registrations\Observers\RegistrationObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;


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

        Gate::policy(Registration::class, RegistrationPolicy::class);

        Registration::observe(RegistrationObserver::class);

        RateLimiter::for('login', function (Request $request) {
    $email = Str::transliterate(
        Str::lower((string) $request->input('email'))
    );

    return Limit::perMinute(5)
        ->by($email . '|' . $request->ip());
});

RateLimiter::for('event-registration', function (Request $request) {
    $userId = $request->user()?->id ?? $request->ip();
    $eventId = $request->route('event')?->id
        ?? $request->route('event');

    return Limit::perMinute(5)
        ->by($userId . '|event|' . $eventId);
});
    }
}
