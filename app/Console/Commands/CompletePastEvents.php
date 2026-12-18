<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;

class CompletePastEvents extends Command
{
    protected $signature = 'events:complete-past';

    protected $description = 'Complete past events and mark confirmed absentees as no-show';

    public function handle(): int
    {
        $completed = 0;
        $noShows = 0;

        Event::query()
            ->where('status', EventStatus::PUBLISHED)
            ->where('ends_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($events) use (&$completed, &$noShows) {
                foreach ($events as $event) {
                    DB::transaction(function () use (
                        $event,
                        &$completed,
                        &$noShows
                    ) {
                        $lockedEvent = Event::query()
                            ->lockForUpdate()
                            ->find($event->id);

                        if (
                            ! $lockedEvent ||
                            $lockedEvent->status !== EventStatus::PUBLISHED ||
                            $lockedEvent->ends_at->isFuture()
                        ) {
                            return;
                        }

                        $lockedEvent->status = EventStatus::COMPLETED;
                        $lockedEvent->save();

                        Registration::query()
                            ->where('event_id', $lockedEvent->id)
                            ->where('status', RegistrationStatus::CONFIRMED)
                            ->orderBy('id')
                            ->chunkById(100, function ($registrations) use (&$noShows) {
                                foreach ($registrations as $registration) {
                                    $registration->status = RegistrationStatus::NO_SHOW;
                                    $registration->save();

                                    $noShows++;
                                }
                            });

                        $completed++;
                    }, 3);
                }
            });

        $this->info("Completed {$completed} event(s).");
        $this->info("Marked {$noShows} registration(s) as no-show.");

        return self::SUCCESS;
    }
}
