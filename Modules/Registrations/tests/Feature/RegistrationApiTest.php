<?php

namespace Modules\Registrations\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;

class RegistrationApiTest extends TestCase
{
    use RefreshDatabase;

    private function publishedEvent(int $capacity = 10): Event
    {
        return Event::factory()->create([
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
            'capacity' => $capacity,
        ]);
    }

    public function test_guest_cannot_register(): void
    {
        $event = $this->publishedEvent();

        $this->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_register(): void
    {
        $user = User::factory()->create();
        $event = $this->publishedEvent();

        $this->actingAs($user)
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_user_can_view_own_registrations(): void
    {
        $user = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/my/registrations')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $registration->id,
            ]);
    }

    public function test_user_cannot_cancel_another_users_registration(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $owner->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($anotherUser)
            ->deleteJson("/api/v1/registrations/{$registration->id}")
            ->assertForbidden();
    }

    public function test_user_can_cancel_own_registration(): void
    {
        $user = User::factory()->create();

        $event = $this->publishedEvent();

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/v1/registrations/{$registration->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }
    public function test_guest_cannot_view_registrations(): void
{
    $this->getJson('/api/v1/my/registrations')
        ->assertUnauthorized();
}
}
