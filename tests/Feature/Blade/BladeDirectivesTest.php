<?php

namespace Tests\Feature\Blade;

use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class BladeDirectivesTest extends TestCase
{
    public function test_datetime_directive_formats_damascus_time(): void
    {
        $date = Carbon::parse('2026-12-20 10:30:00', 'UTC');

        $this->blade('@datetime($date)', [
            'date' => $date,
        ])->assertSee('2026-12-20 13:30');
    }

    public function test_seats_directive_displays_capacity(): void
    {
        $event = (object) ['capacity' => 50];

        $this->blade('@seats($event)', [
            'event' => $event,
        ])->assertSee('50');
    }

    public function test_event_status_directive_displays_status(): void
    {
        $event = (object) ['status' => 'published'];

        $this->blade('@eventStatus($event)', [
            'event' => $event,
        ])->assertSee('published');
    }

    public function test_organizer_directive_hides_content_for_guests(): void
    {
        auth()->logout();

        $this->blade('@organizer Organizer Content @else Guest Content @endorganizer')
            ->assertDontSee('Organizer Content')
            ->assertSee('Guest Content');
    }

    public function test_organizer_directive_allows_authorized_user(): void
{
    $user = new User();

    $this->actingAs($user);

    $this->blade('@organizer Organizer Content @else Guest Content @endorganizer')
        ->assertSee('Organizer Content')
        ->assertDontSee('Guest Content');
}
}
