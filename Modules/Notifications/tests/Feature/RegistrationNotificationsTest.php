<?php

namespace Modules\Notifications\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationNotificationsTest extends TestCase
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

    public function test_confirmed_registration_sends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $event = $this->publishedEvent();

        $this->actingAs($user)
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated();

        Notification::assertSentTo(
            $user,
            RegistrationActivityNotification::class,
            function ($notification) {
                return $notification->activity === 'registration_confirmed';
            }
        );
    }

    public function test_waitlisted_registration_sends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $event = $this->publishedEvent(1);

        Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($user)
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated()
            ->assertJsonPath('data.status', 'waitlisted');

        Notification::assertSentTo(
            $user,
            RegistrationActivityNotification::class,
            function ($notification) {
                return $notification->activity === 'registration_waitlisted';
            }
        );
    }

    public function test_cancelled_registration_sends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $event = $this->publishedEvent();

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/v1/registrations/{$registration->id}")
            ->assertOk();

        Notification::assertSentTo(
            $user,
            RegistrationActivityNotification::class,
            function ($notification) {
                return $notification->activity === 'registration_cancelled';
            }
        );
    }

    public function test_waitlist_promotion_sends_notification(): void
    {
        Notification::fake();

        $event = $this->publishedEvent(1);

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $waitlisted = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $secondUser->id,
            'status' => RegistrationStatus::WAITLISTED,
        ]);

        $confirmed = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $firstUser->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($firstUser)
            ->deleteJson("/api/v1/registrations/{$confirmed->id}")
            ->assertOk();

        Notification::assertSentTo(
            $secondUser,
            RegistrationActivityNotification::class,
            function ($notification) use ($waitlisted) {
                return $notification->activity === 'waitlist_promoted'
                    && $notification->registration->id === $waitlisted->id;
            }
        );
    }
    public function test_user_can_view_own_notifications_only(): void
{
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $user->notify(new RegistrationActivityNotification(
        'registration_confirmed',
        'Your registration is confirmed.',
        Registration::factory()->create(['user_id' => $user->id])
    ));

    $anotherUser->notify(new RegistrationActivityNotification(
        'registration_confirmed',
        'Another user notification.',
        Registration::factory()->create(['user_id' => $anotherUser->id])
    ));

    $this->actingAs($user)
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonFragment([
            'message' => 'Your registration is confirmed.',
        ])
        ->assertJsonMissing([
            'message' => 'Another user notification.',
        ]);
}

public function test_user_can_mark_own_notification_as_read(): void
{
    $user = User::factory()->create();

    $notification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => RegistrationActivityNotification::class,
        'data' => ['message' => 'Test notification'],
    ]);

    $this->actingAs($user)
        ->patchJson("/api/v1/notifications/{$notification->id}/read")
        ->assertOk();

    $this->assertNotNull(
        $notification->fresh()->read_at
    );
}

public function test_user_cannot_mark_another_users_notification_as_read(): void
{
    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $notification = $owner->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => RegistrationActivityNotification::class,
        'data' => ['message' => 'Private notification'],
    ]);

    $this->actingAs($anotherUser)
        ->patchJson("/api/v1/notifications/{$notification->id}/read")
        ->assertNotFound();

    $this->assertNull($notification->fresh()->read_at);
}

public function test_user_can_delete_own_notification(): void
{
    $user = User::factory()->create();

    $notification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => RegistrationActivityNotification::class,
        'data' => ['message' => 'Test notification'],
    ]);

    $this->actingAs($user)
        ->deleteJson("/api/v1/notifications/{$notification->id}")
        ->assertOk();

    $this->assertDatabaseMissing('notifications', [
        'id' => $notification->id,
    ]);
}

public function test_user_cannot_delete_another_users_notification(): void
{
    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $notification = $owner->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => RegistrationActivityNotification::class,
        'data' => ['message' => 'Private notification'],
    ]);

    $this->actingAs($anotherUser)
        ->deleteJson("/api/v1/notifications/{$notification->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('notifications', [
        'id' => $notification->id,
    ]);
}
}
