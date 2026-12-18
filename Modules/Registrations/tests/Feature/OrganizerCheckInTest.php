<?php

namespace Modules\Registrations\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class OrganizerCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedEvent(User $organizer): Event
    {
        return Event::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
        ]);
    }

    public function test_organizer_can_view_event_attendees(): void
    {
        $organizer = User::factory()->create();
        $event = $this->createPublishedEvent($organizer);

        $attendee = User::factory()->create();

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $response = $this->actingAs($organizer)
            ->get(route('registrations.attendees', $event));

        $response->assertOk();
        $response->assertSee($attendee->name);
    }

    public function test_non_organizer_cannot_view_event_attendees(): void
    {
        $organizer = User::factory()->create();
        $otherUser = User::factory()->create();

        $event = $this->createPublishedEvent($organizer);

        $this->actingAs($otherUser)
            ->get(route('registrations.attendees', $event))
            ->assertForbidden();
    }

    public function test_non_organizer_cannot_check_in_attendee(): void
    {
        $organizer = User::factory()->create();
        $otherUser = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createPublishedEvent($organizer);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($otherUser)
            ->post(route('registrations.check-in', $registration))
            ->assertForbidden();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::CONFIRMED->value,
            'checked_in_at' => null,
        ]);
    }

    public function test_organizer_can_check_in_confirmed_attendee(): void
    {
        $organizer = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createPublishedEvent($organizer);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($organizer)
            ->from(route('registrations.attendees', $event))
            ->post(route('registrations.check-in', $registration))
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::ATTENDED->value,
        ]);

        $this->assertNotNull($registration->fresh()->checked_in_at);
    }

    public function test_attendee_cannot_be_checked_in_twice(): void
    {
        $organizer = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createPublishedEvent($organizer);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'status' => RegistrationStatus::ATTENDED,
            'checked_in_at' => now(),
        ]);

        $this->actingAs($organizer)
            ->from(route('registrations.attendees', $event))
            ->post(route('registrations.check-in', $registration))
            ->assertSessionHasErrors('registration');
    }

    public function test_waitlisted_attendee_cannot_be_checked_in(): void
    {
        $organizer = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createPublishedEvent($organizer);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'status' => RegistrationStatus::WAITLISTED,
        ]);

        $this->actingAs($organizer)
            ->from(route('registrations.attendees', $event))
            ->post(route('registrations.check-in', $registration))
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::WAITLISTED->value,
            'checked_in_at' => null,
        ]);
    }
}
