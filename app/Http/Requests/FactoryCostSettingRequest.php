<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FactoryCostSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
            'cost_type' => ['required', 'string', 'max:255'],
            'calculation_method' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
