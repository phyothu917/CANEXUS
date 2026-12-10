<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryPayableCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_payable_id' => ['required', 'integer', 'exists:delivery_payables,id'],
            'factory_cost_setting_id' => ['nullable', 'integer', 'exists:factory_cost_settings,id'],
            'cost_type' => ['required', 'string', 'max:255'],
            'calculation_method' => ['required', 'string', 'max:255'],
            'calculation_basis' => ['nullable', 'numeric', 'min:0'],
            'calculation_unit' => ['nullable', 'string', 'max:255'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
