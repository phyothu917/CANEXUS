<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TripStatusHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trip_assignment_id' => ['required', 'integer', 'exists:trip_assignments,id'],
            'previous_status_id' => ['nullable', 'integer'],
            'new_status_id' => ['required', 'integer'],
            'changed_by' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
