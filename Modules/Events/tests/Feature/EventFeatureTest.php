<?php

namespace Modules\Events\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Tests\TestCase;

class EventFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function publishedEvent(array $attributes = []): Event
    {
        return Event::factory()->create(array_merge([
            'status' => EventStatus::PUBLISHED,
            'is_private' => false,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
        ], $attributes));
    }

    private function validEventData(array $attributes = []): array
    {
        return array_merge([
            'title' => 'Laravel Testing Workshop',
            'description' => 'A practical Laravel workshop.',
            'city' => 'Damascus',
            'location' => 'Damascus',
            'type' => 'in_person',
            'starts_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(10)->addHours(2)->format('Y-m-d H:i:s'),
            'capacity' => 30,
            'is_private' => false,
        ], $attributes);
    }

    public function test_guest_can_view_events_index(): void
    {
        $event = $this->publishedEvent();

        $response = $this->get(route('events.index'));

        $response->assertOk();
        $response->assertSee($event->title);
    }

    public function test_events_index_hides_draft_private_and_past_events(): void
    {
        $visible = $this->publishedEvent();

        $draft = Event::factory()->create([
            'status' => EventStatus::DRAFT,
            'starts_at' => now()->addDays(4),
        ]);

        $private = $this->publishedEvent([
            'is_private' => true,
        ]);

        $past = $this->publishedEvent([
            'starts_at' => now()->subDays(2),
        ]);

        $response = $this->get(route('events.index'));

        $response->assertOk();
        $response->assertSee($visible->title);
        $response->assertDontSee($draft->title);
        $response->assertDontSee($private->title);
        $response->assertDontSee($past->title);
    }

    public function test_events_index_filters_by_city(): void
    {
        $damascus = $this->publishedEvent(['city' => 'Damascus']);
        $latakia = $this->publishedEvent(['city' => 'Latakia']);

        $response = $this->get(route('events.index', ['city' => 'Damascus']));

        $response->assertOk();
        $response->assertSee($damascus->title);
        $response->assertDontSee($latakia->title);
    }

    public function test_events_index_filters_by_type(): void
    {
        $online = $this->publishedEvent(['type' => 'online']);
        $inPerson = $this->publishedEvent(['type' => 'in_person']);

        $response = $this->get(route('events.index', ['type' => 'online']));

        $response->assertOk();
        $response->assertSee($online->title);
        $response->assertDontSee($inPerson->title);
    }

    public function test_events_index_filters_by_date(): void
    {
        $targetDate = now()->addDays(5)->toDateString();

        $matching = $this->publishedEvent([
            'starts_at' => $targetDate . ' 10:00:00',
        ]);

        $other = $this->publishedEvent([
            'starts_at' => now()->addDays(8),
        ]);

        $response = $this->get(route('events.index', ['date' => $targetDate]));

        $response->assertOk();
        $response->assertSee($matching->title);
        $response->assertDontSee($other->title);
    }

    public function test_guest_can_view_public_published_event(): void
    {
        $event = $this->publishedEvent();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_guest_cannot_view_draft_event(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::DRAFT,
        ]);

        $this->get(route('events.show', $event))->assertNotFound();
    }

    public function test_guest_cannot_view_private_event(): void
    {
        $event = $this->publishedEvent([
            'is_private' => true,
        ]);

        $this->get(route('events.show', $event))->assertNotFound();
    }

    public function test_organizer_can_view_own_draft_event(): void
    {
        $organizer = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $organizer->id,
            'status' => EventStatus::DRAFT,
        ]);

        $this->actingAs($organizer)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_guest_is_redirected_from_event_creation_page(): void
    {
        $this->get(route('events.create'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_event_creation_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('إنشاء فعالية جديدة');
    }

    public function test_authenticated_user_can_create_event_as_draft(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('events.store'), $this->validEventData());

        $response->assertRedirect();

        $this->assertDatabaseHas('events', [
            'title' => 'Laravel Testing Workshop',
            'organizer_id' => $user->id,
            'status' => EventStatus::DRAFT->value,
        ]);
    }

    public function test_organizer_can_view_edit_page(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('events.edit', $event))
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_organizer_can_update_own_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->put(route('events.update', $event), [
                'title' => 'Updated Laravel Event',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Laravel Event',
        ]);
    }

    public function test_non_organizer_cannot_edit_event(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('events.edit', $event))
            ->assertForbidden();
    }

    public function test_non_organizer_cannot_update_event(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('events.update', $event), [
                'title' => 'Unauthorized update',
            ])
            ->assertForbidden();
    }

    public function test_organizer_can_delete_own_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('events.index'));

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }

    public function test_non_organizer_cannot_delete_event(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('events.destroy', $event))
            ->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
        ]);
    }

    public function test_api_index_returns_only_public_published_future_events(): void
    {
        $visible = $this->publishedEvent();

        $private = $this->publishedEvent(['is_private' => true]);

        $draft = Event::factory()->create([
            'status' => EventStatus::DRAFT,
        ]);

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonFragment(['title' => $visible->title])
            ->assertJsonMissing(['title' => $private->title])
            ->assertJsonMissing(['title' => $draft->title]);
    }

    public function test_api_can_show_public_event(): void
    {
        $event = $this->publishedEvent();

        $this->getJson('/api/v1/events/' . $event->id)
            ->assertOk()
            ->assertJsonFragment(['title' => $event->title]);
    }

    public function test_api_cannot_show_private_event(): void
    {
        $event = $this->publishedEvent(['is_private' => true]);

        $this->getJson('/api/v1/events/' . $event->id)
            ->assertNotFound();
    }

    public function test_guest_cannot_create_event_through_api(): void
    {
        $this->postJson('/api/v1/events', $this->validEventData())
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_event_through_api(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson(
            '/api/v1/events',
            $this->validEventData()
        );

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Laravel Testing Workshop');

        $this->assertDatabaseHas('events', [
            'title' => 'Laravel Testing Workshop',
            'organizer_id' => $user->id,
            'status' => EventStatus::DRAFT->value,
        ]);
    }

    public function test_api_owner_can_update_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/events/' . $event->id, [
            'title' => 'API Updated Event',
        ])->assertOk()
          ->assertJsonPath('data.title', 'API Updated Event');
    }

    public function test_api_non_owner_cannot_update_event(): void
    {
        $event = Event::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/events/' . $event->id, [
            'title' => 'Unauthorized API update',
        ])->assertForbidden();
    }

    public function test_api_owner_can_delete_event(): void
    {
        $user = User::factory()->create();

        $event = Event::factory()->create([
            'organizer_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/events/' . $event->id)
            ->assertOk()
            ->assertJsonFragment([
                'message' => 'Event deleted successfully.',
            ]);

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }

    public function test_api_rejects_invalid_event_data(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/events', [
            'title' => '',
            'city' => '',
            'type' => 'invalid',
        ])->assertUnprocessable()
          ->assertJsonValidationErrors(['title', 'city', 'type']);
    }
}