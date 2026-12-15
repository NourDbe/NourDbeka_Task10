<?php

namespace Modules\Events\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'city' => $this->city,
            'location' => $this->location,
            'meeting_url' => $this->meeting_url,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'is_private' => $this->is_private,
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'registration_deadline' => $this->registration_deadline?->toISOString(),
            'capacity' => $this->capacity,
            'cover_image' => $this->cover_image,
            'organizer' => [
                'id' => $this->whenLoaded('organizer', fn () => $this->organizer?->id),
                'name' => $this->whenLoaded('organizer', fn () => $this->organizer?->name),
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
