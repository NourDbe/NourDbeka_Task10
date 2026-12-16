<?php

namespace Tests\Feature\Blade;

use Tests\TestCase;

class BladeLayoutsTest extends TestCase
{
    public function test_main_layout_renders_named_title_and_content_slots(): void
    {
        $this->blade('
            <x-layouts.app>
                <x-slot:title>Upcoming Events</x-slot:title>
                <x-slot:actions><button>Create Event</button></x-slot:actions>
                <p>Welcome to Lamma</p>
            </x-layouts.app>
        ')
            ->assertSee('Upcoming Events')
            ->assertSee('Create Event')
            ->assertSee('Welcome to Lamma');
    }

    public function test_organizer_layout_renders_named_slots(): void
    {
        $this->blade('
            <x-layouts.organizer>
                <x-slot:title>Organizer Dashboard</x-slot:title>
                <x-slot:actions><button>New Event</button></x-slot:actions>
                <p>Manage your events</p>
            </x-layouts.organizer>
        ')
            ->assertSee('Organizer Dashboard')
            ->assertSee('New Event')
            ->assertSee('Manage your events');
    }
}
