<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as EventFacade;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\EventReminderRequested;
use Modules\Registrations\Models\Registration;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send reminders approximately 24 hours before events';

    public function handle(): int
    {
        $from = now()->addHours(23);
        $until = now()->addHours(24);

        $events = Event::query()
            ->where('status', EventStatus::PUBLISHED)
            ->whereBetween('starts_at', [$from, $until])
            ->with(['organizer'])
            ->get();

        $sent = 0;

        foreach ($events as $event) {
            Registration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::CONFIRMED)
                ->whereNull('reminder_sent_at')
                ->orderBy('id')
                ->chunkById(100, function ($registrations) use (&$sent) {
                    foreach ($registrations as $registration) {
                        $claimed = Registration::query()
                            ->whereKey($registration->id)
                            ->where('status', RegistrationStatus::CONFIRMED)
                            ->whereNull('reminder_sent_at')
                            ->update([
                                'reminder_sent_at' => now(),
                                'updated_at' => now(),
                            ]);

                        if (! $claimed) {
                            continue;
                        }

                        EventFacade::dispatch(
                            new EventReminderRequested(
                                $registration->fresh(['event', 'user'])
                            )
                        );

                        $sent++;
                    }
                });
        }

        $this->info("Queued {$sent} event reminder(s).");

        return self::SUCCESS;
    }
}
