<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_registrations(): void
    {
        $this->get(route('registrations.index'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_from_notifications(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_registrations(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('registrations.index'))
            ->assertOk();
    }

    public function test_authenticated_user_can_access_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
