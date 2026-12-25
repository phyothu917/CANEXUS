<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TripAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->routeIs('*.trip-assignments.status.update')) {
            return [
                'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
                'reason' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return [
            'supply_request_id' => ['required', 'integer', 'exists:supply_requests,id'],
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
            'driver_team_member_id' => ['required', 'integer', 'exists:transport_team_members,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'scheduled_at' => ['required', 'date'],
            'planned_tonnage' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

}
