<?php

namespace Modules\Events\Observers;

use Illuminate\Support\Str;
use Modules\Events\Models\Event;
use Modules\Events\Services\EventService;

class EventObserver
{
    public function creating(Event $event): void
    {
        if (empty($event->slug)) {
            $baseSlug = Str::slug($event->title);
            $slug = $baseSlug;
            $counter = 1;

            while (Event::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $event->slug = $slug;
        }
    }

    public function saved(Event $event): void
    {
        app(EventService::class)->clearUpcomingCache();
    }

    public function deleted(Event $event): void
    {
        app(EventService::class)->clearUpcomingCache();
    }
}
