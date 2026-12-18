<?php

namespace Modules\Notifications\Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Notifications\Listeners\RegistrationCancelledListener;
use Modules\Notifications\Listeners\RegistrationConfirmedListener;
use Modules\Notifications\Listeners\RegistrationWaitlistedListener;
use Modules\Notifications\Listeners\WaitlistPromotedListener;
use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Events\RegistrationCancelled;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\RegistrationWaitlisted;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Enums\RegistrationStatus;
use Tests\TestCase;

class NotificationListenersTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): Registration
    {
        $event = Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
        ]);

        return Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);
    }

    public function test_confirmed_listener_notifies_registration_owner(): void
    {
        Notification::fake();

        $registration = $this->registration();

        (new RegistrationConfirmedListener())->handle(
            new RegistrationConfirmed($registration)
        );

        Notification::assertSentTo(
            $registration->user,
            RegistrationActivityNotification::class,
            fn ($notification) =>
                $notification->activity === 'registration_confirmed'
        );
    }

    public function test_waitlisted_listener_notifies_registration_owner(): void
    {
        Notification::fake();

        $registration = $this->registration();

        (new RegistrationWaitlistedListener())->handle(
            new RegistrationWaitlisted($registration)
        );

        Notification::assertSentTo(
            $registration->user,
            RegistrationActivityNotification::class,
            fn ($notification) =>
                $notification->activity === 'registration_waitlisted'
        );
    }

    public function test_cancelled_listener_notifies_registration_owner(): void
    {
        Notification::fake();

        $registration = $this->registration();

        (new RegistrationCancelledListener())->handle(
            new RegistrationCancelled($registration)
        );

        Notification::assertSentTo(
            $registration->user,
            RegistrationActivityNotification::class,
            fn ($notification) =>
                $notification->activity === 'registration_cancelled'
        );
    }

    public function test_waitlist_promoted_listener_notifies_registration_owner(): void
    {
        Notification::fake();

        $registration = $this->registration();

        (new WaitlistPromotedListener())->handle(
            new WaitlistPromoted($registration)
        );

        Notification::assertSentTo(
            $registration->user,
            RegistrationActivityNotification::class,
            fn ($notification) =>
                $notification->activity === 'waitlist_promoted'
        );
    }
}