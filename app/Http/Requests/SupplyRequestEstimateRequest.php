<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'requested_quantity' => ['required', 'numeric', 'gt:0'],
            'expected_harvest_date' => ['required', 'date'],
        ];
    }
}
