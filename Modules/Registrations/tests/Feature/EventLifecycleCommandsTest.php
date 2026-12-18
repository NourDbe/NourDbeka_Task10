<?php

namespace Modules\Registrations\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\EventReminderRequested;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class EventLifecycleCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminders_are_sent_only_to_confirmed_registrations_and_not_duplicated(): void
    {
        EventFacade::fake([EventReminderRequested::class]);

        $event = Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addHours(23)->addMinutes(30),
            'ends_at' => now()->addHours(25),
        ]);

        $confirmed = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $waitlisted = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::WAITLISTED,
        ]);

        $this->artisan('events:send-reminders')
            ->assertExitCode(0);

        EventFacade::assertDispatchedTimes(
            EventReminderRequested::class,
            1
        );

        $this->assertNotNull($confirmed->fresh()->reminder_sent_at);
        $this->assertNull($waitlisted->fresh()->reminder_sent_at);

        // Running the command again must not dispatch the same reminder.
        $this->artisan('events:send-reminders')
            ->assertExitCode(0);

        EventFacade::assertDispatchedTimes(
            EventReminderRequested::class,
            1
        );
    }

    public function test_past_published_event_is_completed_and_confirmed_registrations_become_no_show(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->subHours(4),
            'ends_at' => now()->subHours(2),
        ]);

        $confirmed = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $attended = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::ATTENDED,
        ]);

        $waitlisted = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::WAITLISTED,
        ]);

        $cancelled = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CANCELLED,
        ]);

        $this->artisan('events:complete-past')
            ->assertExitCode(0);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::COMPLETED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $confirmed->id,
            'status' => RegistrationStatus::NO_SHOW->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $attended->id,
            'status' => RegistrationStatus::ATTENDED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $waitlisted->id,
            'status' => RegistrationStatus::WAITLISTED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $cancelled->id,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);
    }

    public function test_future_published_event_is_not_completed(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
        ]);

        $this->artisan('events:complete-past')
            ->assertExitCode(0);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::PUBLISHED->value,
        ]);
    }

    public function test_cancelled_past_event_is_not_completed(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::CANCELLED,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHours(2),
        ]);

        $this->artisan('events:complete-past')
            ->assertExitCode(0);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::CANCELLED->value,
        ]);
    }
}