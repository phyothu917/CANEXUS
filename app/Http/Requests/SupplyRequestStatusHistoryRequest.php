<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestStatusHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supply_request_id' => ['required', 'integer', 'exists:supply_requests,id'],
            'previous_status' => ['nullable', 'string', 'max:50'],
            'new_status' => ['required', 'string', 'max:50'],
            'changed_by' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
