<?php

namespace Modules\Registrations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Events\Models\Event;
use Modules\Registrations\Database\Factories\RegistrationFactory;
use Modules\Registrations\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use App\Models\AuditLog;

#[UseFactory(RegistrationFactory::class)]
class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'user_id',
        'status',
        'check_in_token',
        'checked_in_at',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'checked_in_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditLogs(): MorphMany
{
    return $this->morphMany(AuditLog::class, 'auditable');
}
}
