<?php

namespace Modules\Registrations\Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Services\RegistrationService;

class RegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(RegistrationService::class);
    }

    private function publishedEvent(int $capacity = 10): Event
    {
        return Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
            'capacity' => $capacity,
        ]);
    }

    public function test_user_can_register_successfully(): void
    {
        $event = $this->publishedEvent();
        $user = User::factory()->create();

        $registration = $this->service->register($event, $user->id);

        $this->assertEquals(
            RegistrationStatus::CONFIRMED,
            $registration->status
        );
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = $this->publishedEvent();
        $user = User::factory()->create();

        $this->service->register($event, $user->id);

        $this->expectException(ValidationException::class);

        $this->service->register($event, $user->id);
    }

    public function test_full_event_places_user_on_waitlist(): void
    {
        $event = $this->publishedEvent(1);

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->service->register($event, $firstUser->id);

        $secondRegistration = $this->service->register(
            $event,
            $secondUser->id
        );

        $this->assertEquals(
            RegistrationStatus::WAITLISTED,
            $secondRegistration->status
        );
    }

    public function test_cancellation_promotes_first_waitlisted_user(): void
    {
        $event = $this->publishedEvent(1);

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $confirmed = $this->service->register($event, $firstUser->id);
        $waitlisted = $this->service->register($event, $secondUser->id);

        $this->service->cancel($confirmed, $firstUser->id);

        $this->assertEquals(
            RegistrationStatus::CONFIRMED,
            $waitlisted->fresh()->status
        );
    }

    public function test_cancellation_is_rejected_within_three_hours(): void
    {
        $event = $this->publishedEvent();

        $event->update([
            'starts_at' => now()->addHours(2),
        ]);

        $user = User::factory()->create();

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->expectException(ValidationException::class);

        $this->service->cancel($registration, $user->id);
    }
    public function test_user_can_register_again_after_cancellation(): void
{
    $event = $this->publishedEvent();
    $user = User::factory()->create();

    $registration = $this->service->register($event, $user->id);

    $this->service->cancel($registration, $user->id);

    $newRegistration = $this->service->register($event, $user->id);

    $this->assertEquals(
        $registration->id,
        $newRegistration->id
    );

    $this->assertEquals(
        RegistrationStatus::CONFIRMED,
        $newRegistration->status
    );

    $this->assertDatabaseCount('registrations', 1);
}
}
