<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    public function test_login_is_limited_after_five_attempts_per_minute(): void
    {
        RateLimiter::clear('test@example.com|' . request()->ip());

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'test@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post(route('login.store'), [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}
