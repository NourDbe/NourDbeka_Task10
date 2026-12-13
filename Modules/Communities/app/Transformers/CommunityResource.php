<?php

namespace Modules\Communities\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'city' => $this->city,
            'cover_image' => $this->cover_image,
            'is_private' => $this->is_private,
            'created_at' => $this->created_at?->toISOString(),

            'creator' => [
                'id' => $this->whenLoaded('creator', fn () => $this->creator->id),
                'name' => $this->whenLoaded('creator', fn () => $this->creator->name),
            ],
        ];
    }
}
