<?php

namespace Tests\Feature\Blade;

use Tests\TestCase;

class BladeComponentsTest extends TestCase
{
    public function test_alert_component_renders(): void
    {
        $this->blade('<x-alert type="success" message="Saved" />')
            ->assertSee('Saved')
            ->assertSee('alert-success');
    }

    public function test_stat_card_component_renders(): void
    {
        $this->blade(
            '<x-stat-card title="Events" value="10" description="Total events" />'
        )
            ->assertSee('Events')
            ->assertSee('10')
            ->assertSee('Total events');
    }

    public function test_event_card_component_renders(): void
    {
        $this->blade(
            '<x-event-card title="Laravel Meetup" city="Damascus" date="2026-12-20" />'
        )
            ->assertSee('Laravel Meetup')
            ->assertSee('Damascus');
    }

    public function test_status_badge_component_renders(): void
    {
        $this->blade('<x-status-badge status="confirmed" />')
            ->assertSee('confirmed')
            ->assertSee('badge-success');
    }

    public function test_page_header_component_renders(): void
    {
        $this->blade(
            '<x-page-header title="Events" description="Upcoming events" />'
        )
            ->assertSee('Events')
            ->assertSee('Upcoming events');
    }

    public function test_empty_state_component_renders(): void
    {
        $this->blade(
            '<x-empty-state title="No events" description="Try again later" />'
        )
            ->assertSee('No events')
            ->assertSee('Try again later');
    }
}
