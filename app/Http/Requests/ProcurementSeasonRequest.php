<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcurementSeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'starting_date' => ['required', 'date'],
            'ending_date' => ['required', 'date', 'after_or_equal:starting_date'],
            'total_capacity_tons' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
