<?php

namespace Modules\Notifications\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationGuestAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_notifications(): void
    {
        $this->getJson('/api/v1/notifications')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_mark_notification_as_read(): void
    {
        $this->patchJson(
            '/api/v1/notifications/00000000-0000-4000-8000-000000000001/read'
        )->assertUnauthorized();
    }

    public function test_guest_cannot_delete_notification(): void
    {
        $this->deleteJson(
            '/api/v1/notifications/00000000-0000-4000-8000-000000000001'
        )->assertUnauthorized();
    }
}