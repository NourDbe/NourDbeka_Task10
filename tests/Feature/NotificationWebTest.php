<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Notifications\Notifications\RegistrationActivityNotification;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class NotificationWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_see_only_their_own_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $user->id,
        ]);

        $otherRegistration = Registration::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $user->notify(new RegistrationActivityNotification(
            'confirmed',
            'Your registration is confirmed.',
            $registration
        ));

        $otherUser->notify(new RegistrationActivityNotification(
            'confirmed',
            'Another user registration.',
            $otherRegistration
        ));

        $response = $this->actingAs($user)
            ->get(route('notifications.index'));

        $response->assertOk();

        $response->assertSee('Your registration is confirmed.');
        $response->assertDontSee('Another user registration.');
    }

    public function test_user_can_mark_their_own_notification_as_read(): void
    {
        $user = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $user->id,
        ]);

        $user->notify(new RegistrationActivityNotification(
            'confirmed',
            'Registration confirmed.',
            $registration
        ));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull(
            $user->notifications()->firstOrFail()->read_at
        );
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $otherUser->notify(new RegistrationActivityNotification(
            'confirmed',
            'Other user notification.',
            $registration
        ));

        $notification = $otherUser->notifications()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_can_delete_their_own_notification(): void
    {
        $user = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $user->id,
        ]);

        $user->notify(new RegistrationActivityNotification(
            'confirmed',
            'Registration confirmed.',
            $registration
        ));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('notifications.destroy', $notification->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_notification(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $registration = Registration::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $otherUser->notify(new RegistrationActivityNotification(
            'confirmed',
            'Other user notification.',
            $registration
        ));

        $notification = $otherUser->notifications()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('notifications.destroy', $notification->id))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
        ]);
    }
}
