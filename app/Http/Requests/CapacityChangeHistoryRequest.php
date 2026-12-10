<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CapacityChangeHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'procurement_season_id' => ['required', 'integer', 'exists:procurement_seasons,id'],
            'previous_capacity_tons' => ['nullable', 'numeric', 'min:0'],
            'new_capacity_tons' => ['required', 'numeric', 'min:0'],
            'changed_by' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
