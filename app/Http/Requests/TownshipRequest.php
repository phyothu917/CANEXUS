<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TownshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $townshipId = $this->route('township')?->getKey() ?? $this->route('id');

        return [
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'source_id' => [
                'required',
                'string',
                'max:40',
                Rule::unique('townships', 'source_id')->ignore($townshipId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'name_local' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
