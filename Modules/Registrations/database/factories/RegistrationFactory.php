<?php

namespace Modules\Registrations\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;

class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'status' => RegistrationStatus::CONFIRMED,
            'check_in_token' => null,
            'checked_in_at' => null,
        ];
    }
}
