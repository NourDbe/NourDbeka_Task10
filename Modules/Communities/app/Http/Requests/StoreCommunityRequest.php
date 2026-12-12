<?php

namespace Modules\Communities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city' => ['required', 'string', 'max:100'],
            'is_private' => ['sometimes', 'boolean'],
        ];
    }
}
