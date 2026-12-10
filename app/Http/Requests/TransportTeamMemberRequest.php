<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransportTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
            'factory_membership_id' => ['required', 'integer', 'exists:factory_memberships,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'status_id' => ['required', 'integer'],
        ];
    }
}
