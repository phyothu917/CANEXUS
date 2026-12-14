<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplyRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'farm_id' => [
                'nullable',
                'integer',
                Rule::exists('farms', 'id')->where('user_id', $this->user()?->id),
            ],
            'farm_location' => ['required_without:farm_id', 'nullable', 'string', 'max:255'],
            'requested_quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'expected_harvest_date' => ['required', 'date', 'after_or_equal:today'],
            'additional_notes' => ['nullable', 'string', 'max:2000'],
            'method_type' => ['required', 'in:mobile_wallet,bank_transfer,cash'],
            'provider_name' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:100'],
            'account_holder_name' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:150'],
            'account_number' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:255'],
            'additional_information' => ['nullable', 'string', 'max:1000'],
        ];
    }

}
