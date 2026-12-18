<?php

namespace Modules\Events\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Events\Enums\EventType;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'community_id' => ['nullable', 'integer', 'exists:communities,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'url', 'max:255'],
            'type' => ['required', Rule::enum(EventType::class)],
            'is_private' => ['sometimes', 'boolean'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'registration_deadline' => ['nullable', 'date', 'before:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'cover_image' => [
    'sometimes',
    'nullable',
    'image',
    'mimes:jpg,jpeg,png,webp',
    'max:2048',
],
        ];
    }
}
