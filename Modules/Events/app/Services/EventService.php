<?php

namespace Modules\Events\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;

class EventService
{
    public function upcoming()
    {
        return Cache::remember(
            'events.upcoming',
            now()->addMinutes(10),
            fn () => Event::query()
                ->where('status', EventStatus::PUBLISHED)
                ->where('starts_at', '>=', now())
                ->with('organizer')
                ->orderBy('starts_at')
                ->get()
        );
    }

    public function clearUpcomingCache(): void
    {
        Cache::forget('events.upcoming');
    }
}
