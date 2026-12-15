<?php

namespace Modules\Events\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Models\Event;
use App\Models\User;

class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);
        $startsAt = fake()->dateTimeBetween('+1 week', '+2 months');

        return [
            'organizer_id' => User::factory(),
            'community_id' => null,
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::lower(Str::random(6)),
            'description' => fake()->paragraph(),
            'city' => fake()->randomElement(['Damascus', 'Latakia', 'Aleppo']),
            'location' => fake()->address(),
            'meeting_url' => null,
            'type' => EventType::IN_PERSON,
            'status' => EventStatus::DRAFT,
            'is_private' => false,
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+2 hours'),
            'registration_deadline' => null,
            'capacity' => fake()->numberBetween(10, 100),
            'cover_image' => null,
            'published_at' => null,
        ];
    }
}
