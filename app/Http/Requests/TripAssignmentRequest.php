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
        return [
            'supply_request_id' => ['required', 'integer', 'exists:supply_requests,id'],
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
            'driver_team_member_id' => ['nullable', 'integer', 'exists:transport_team_members,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'trip_number' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
            'planned_tonnage' => ['required', 'numeric', 'min:0'],
            'status_id' => ['required', 'integer'],
            'assigned_by' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
