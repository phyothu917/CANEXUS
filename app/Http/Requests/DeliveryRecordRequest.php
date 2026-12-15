<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trip_assignment_id' => ['required', 'integer', 'exists:trip_assignments,id'],
            'gross_weight_tons' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'tare_weight_tons' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'lt:gross_weight_tons'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
