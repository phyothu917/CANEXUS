<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryPayableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_record_id' => ['required', 'integer', 'exists:delivery_records,id'],
            'factory_cane_price_id' => ['nullable', 'integer', 'exists:factory_cane_prices,id'],
            'cane_price_per_ton' => ['required', 'numeric', 'min:0'],
            'gross_amount' => ['required', 'numeric', 'min:0'],
            'total_deductions' => ['required', 'numeric', 'min:0'],
            'net_payable' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'calculated_at' => ['nullable', 'date'],
            'calculated_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
