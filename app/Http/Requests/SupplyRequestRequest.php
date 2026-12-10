<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'request_number' => ['required', 'string', 'max:255'],
            'farmer_id' => ['required', 'integer', 'exists:users,id'],
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'procurement_season_id' => ['nullable', 'integer', 'exists:procurement_seasons,id'],
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'farm_location' => ['nullable', 'string', 'max:255'],
            'township_id' => ['nullable', 'integer', 'exists:townships,id'],
            'requested_quantity' => ['required', 'numeric', 'min:0'],
            'accepted_quantity' => ['nullable', 'numeric', 'min:0'],
            'expected_harvest_date' => ['nullable', 'date'],
            'additional_notes' => ['nullable', 'string', 'max:5000'],
            'estimated_distance_miles' => ['nullable', 'numeric', 'min:0'],
            'estimated_cane_price_per_ton' => ['nullable', 'numeric', 'min:0'],
            'estimated_transport_cost_method' => ['nullable', 'string', 'max:255'],
            'estimated_transport_rate' => ['nullable', 'numeric', 'min:0'],
            'estimated_transport_cost' => ['nullable', 'numeric', 'min:0'],
            'estimated_labor_cost_method' => ['nullable', 'string', 'max:255'],
            'estimated_labor_rate' => ['nullable', 'numeric', 'min:0'],
            'estimated_labor_cost' => ['nullable', 'numeric', 'min:0'],
            'estimated_other_deductions' => ['nullable', 'numeric', 'min:0'],
            'estimated_gross_amount' => ['nullable', 'numeric', 'min:0'],
            'estimated_net_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'max:50'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
            'reviewed_by' => ['nullable', 'integer', 'exists:users,id'],
            'reviewed_at' => ['nullable', 'date'],
            'cancelled_at' => ['nullable', 'date'],
            'cancelled_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
