<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SystemMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'message_type' => ['required', 'string', 'max:50'],
            'target_audience' => ['required', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
