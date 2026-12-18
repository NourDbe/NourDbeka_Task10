<?php

namespace Modules\Registrations\Observers;

use App\Models\AuditLog;
use Modules\Registrations\Models\Registration;

class RegistrationObserver
{
   public function updated(Registration $registration): void
{
    if (! $registration->wasChanged('status')) {
        return;
    }

    $oldStatus = $registration->getRawOriginal('status');
    $newStatus = $registration->getChanges()['status'] ?? null;

    if ($oldStatus === $newStatus) {
        return;
    }

    $auditLog = new AuditLog([
        'user_id' => auth()->id(),
        'event' => 'status_changed',
        'old_values' => [
            'status' => $oldStatus,
        ],
        'new_values' => [
            'status' => $newStatus,
        ],
    ]);

    $registration->auditLogs()->save($auditLog);
}
}
