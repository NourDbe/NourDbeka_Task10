<?php

namespace Modules\Registrations\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'user_id' => $this->user_id,
            'status' => $this->status->value,
            'checked_in_at' => $this->checked_in_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
