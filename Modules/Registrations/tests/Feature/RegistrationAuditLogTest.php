<?php

namespace Modules\Registrations\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class RegistrationAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_change_creates_audit_log(): void
    {
        $user = User::factory()->create();

        $registration = Registration::factory()->create([
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($user);

        $registration->update([
            'status' => RegistrationStatus::ATTENDED,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'auditable_type' => Registration::class,
            'auditable_id' => $registration->id,
            'event' => 'status_changed',
        ]);

        $audit = $registration->auditLogs()->firstOrFail();

        $this->assertSame(
            RegistrationStatus::CONFIRMED->value,
            $audit->old_values['status']
        );

        $this->assertSame(
            RegistrationStatus::ATTENDED->value,
            $audit->new_values['status']
        );
    }

    public function test_non_status_update_does_not_create_audit_log(): void
    {
        $registration = Registration::factory()->create([
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $registration->update([
            'check_in_token' => 'test-token',
        ]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_log_is_rolled_back_with_registration_transaction(): void
    {
        $registration = Registration::factory()->create([
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        try {
            DB::transaction(function () use ($registration) {
                $registration->update([
                    'status' => RegistrationStatus::ATTENDED,
                ]);

                throw new \RuntimeException('Force transaction rollback.');
            });
        } catch (\RuntimeException) {
            // Expected rollback.
        }

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_log_can_be_created_without_authenticated_user(): void
    {
        $registration = Registration::factory()->create([
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $registration->update([
            'status' => RegistrationStatus::NO_SHOW,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'auditable_type' => Registration::class,
            'auditable_id' => $registration->id,
            'event' => 'status_changed',
        ]);
    }
}
