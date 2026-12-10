<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FactoryCanePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'procurement_season_id' => ['required', 'integer', 'exists:procurement_seasons,id'],
            'price_per_ton' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
