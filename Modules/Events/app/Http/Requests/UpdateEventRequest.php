<?php

namespace Modules\Events\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Support\Carbon;
use Modules\Events\Enums\EventType;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string'],
            'city' => ['sometimes', 'required', 'string', 'max:100'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meeting_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'type' => ['sometimes', 'required', Rule::enum(EventType::class)],
            'is_private' => ['sometimes', 'boolean'],
            'starts_at' => ['sometimes', 'required', 'date', 'after:now'],
            'ends_at' => ['sometimes', 'required', 'date'],
            'registration_deadline' => ['sometimes', 'nullable', 'date'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'cover_image' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('starts_at') ||
                    $validator->errors()->has('ends_at')) {
                    return;
                }

                $event = $this->route('event');

                $start = $this->input(
                    'starts_at',
                    $event?->starts_at
                );

                $end = $this->input(
                    'ends_at',
                    $event?->ends_at
                );

                if ($start && $end &&
                    Carbon::parse($end)->lessThanOrEqualTo(Carbon::parse($start))) {
                    $validator->errors()->add(
                        'ends_at',
                        'تاريخ انتهاء الفعالية يجب أن يكون بعد تاريخ بدايتها.'
                    );
                }
            },
        ];
    }
}