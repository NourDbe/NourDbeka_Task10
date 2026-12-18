<?php

namespace Modules\Events\Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Events\Policies\EventPolicy;
use Modules\Events\Services\EventService;
use Tests\TestCase;

class EventServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_authenticated_user_can_create_event(): void
    {
        $this->assertTrue((new EventPolicy())->create(User::factory()->make()));
    }

    public function test_only_organizer_can_update_event(): void
    {
        $organizer = User::factory()->create();
        $anotherUser = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $organizer->id,
        ]);

        $policy = new EventPolicy();

        $this->assertTrue($policy->update($organizer, $event));
        $this->assertFalse($policy->update($anotherUser, $event));
    }

    public function test_only_organizer_can_delete_event(): void
    {
        $organizer = User::factory()->create();
        $anotherUser = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $organizer->id,
        ]);

        $policy = new EventPolicy();

        $this->assertTrue($policy->delete($organizer, $event));
        $this->assertFalse($policy->delete($anotherUser, $event));
    }

    public function test_observer_generates_unique_slug(): void
    {
        $organizer = User::factory()->create();

        $first = Event::factory()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Laravel Community Meeting',
            'slug' => null,
        ]);

        $second = Event::factory()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Laravel Community Meeting',
            'slug' => null,
        ]);

        $this->assertSame('laravel-community-meeting', $first->slug);
        $this->assertSame('laravel-community-meeting-1', $second->slug);
    }

    public function test_upcoming_returns_published_future_events(): void
    {
        Cache::flush();

        $organizer = User::factory()->create();

        $published = Event::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(5),
        ]);

        Event::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => EventStatus::DRAFT,
            'starts_at' => now()->addDays(3),
        ]);

        Event::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->subDays(2),
        ]);

        $events = app(EventService::class)->upcoming();

        $this->assertCount(1, $events);
        $this->assertTrue($events->first()->is($published));
    }

    public function test_saving_event_clears_upcoming_cache(): void
    {
        Cache::put('events.upcoming', collect(['stale']), now()->addHour());

        $event = Event::factory()->create();

        $this->assertFalse(Cache::has('events.upcoming'));

        Cache::put('events.upcoming', collect(['stale']), now()->addHour());

        $event->update(['title' => 'Updated event']);

        $this->assertFalse(Cache::has('events.upcoming'));

        Cache::put('events.upcoming', collect(['stale']), now()->addHour());

        $event->delete();

        $this->assertFalse(Cache::has('events.upcoming'));
    }
}