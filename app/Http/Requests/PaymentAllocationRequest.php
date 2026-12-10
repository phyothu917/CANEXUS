<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'delivery_payable_id' => ['required', 'integer', 'exists:delivery_payables,id'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
