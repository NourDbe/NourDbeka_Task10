<?php

namespace Modules\Events\Policies;

use App\Models\User;
use Modules\Events\Models\Event;

class EventPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Event $event): bool
    {
        return $event->organizer_id === $user->id;
    }

    public function delete(User $user, Event $event): bool
    {
        return $event->organizer_id === $user->id;
    }
}
