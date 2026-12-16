<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'payment_method_key' => [
                'required',
                'string',
                Rule::in(['cash', 'bank-transfer', 'mobile-wallet']),
            ],
            'payment_status_key' => [
                'required',
                'string',
                Rule::in(['pending', 'paid']),
            ],
            'selected_payables' => ['required', 'array', 'min:1'],
            'selected_payables.*' => [
                'required',
                'integer',
                'distinct',
                'exists:delivery_payables,id',
            ],
            'allocated_amounts' => ['required', 'array'],
            'allocated_amounts.*' => [
                'nullable',
                'numeric',
                'regex:/^\\d+(\\.\\d{1,2})?$/',
            ],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}
