<?php

namespace Modules\Events\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Modules\Events\Database\Factories\EventFactory;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use App\Models\User;
use Modules\Communities\Models\Community;
use Modules\Events\Observers\EventObserver;

#[ObservedBy([EventObserver::class])]
#[UseFactory(EventFactory::class)]
class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'organizer_id',
        'community_id',
        'title',
        'slug',
        'description',
        'city',
        'location',
        'meeting_url',
        'type',
        'status',
        'is_private',
        'starts_at',
        'ends_at',
        'registration_deadline',
        'capacity',
        'cover_image',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'is_private' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'published_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
