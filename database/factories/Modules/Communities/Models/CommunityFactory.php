<?php

namespace Database\Factories\Modules\Communities\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Communities\Models\Community;

class CommunityFactory extends Factory
{
    protected $model = Community::class;

    public function definition(): array
    {
        return [
            'created_by' => \App\Models\User::factory(),
            'name' => fake()->unique()->company(),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(),
            'city' => fake()->city(),
            'cover_image' => null,
            'is_private' => true,
            'is_active' => true,
        ];
    }
}
