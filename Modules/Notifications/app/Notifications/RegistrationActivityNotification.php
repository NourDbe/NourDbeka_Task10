<?php

namespace Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Registrations\Models\Registration;

class RegistrationActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $activity,
        public string $message,
        public Registration $registration
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $registration = $this->registration->loadMissing('event');

        return [
            'activity' => $this->activity,
            'message' => $this->message,
            'registration_id' => $registration->id,
            'event_id' => $registration->event_id,
            'event_title' => $registration->event?->title,
            'event_starts_at' => $registration->event?->starts_at?->toISOString(),
        ];
    }
}
