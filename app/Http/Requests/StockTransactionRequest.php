<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_record_id' => ['nullable', 'integer', 'exists:delivery_records,id'],
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'quantity_tons' => ['required', 'numeric', 'not_in:0'],
            'transaction_type_id' => ['required', 'integer'],
            'recorded_by' => ['nullable', 'integer', 'exists:users,id'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
