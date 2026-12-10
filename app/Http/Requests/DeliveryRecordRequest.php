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
            'gross_weight_tons' => ['required', 'numeric', 'min:0'],
            'tare_weight_tons' => ['required', 'numeric', 'min:0'],
            'weighbridge_ticket_number' => ['nullable', 'string', 'max:255'],
            'weighed_at' => ['nullable', 'date'],
            'recorded_by' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
