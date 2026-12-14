<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FactoryTransportTeamAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supply_request_ids' => ['required', 'array', 'min:1', 'max:3'],
            'supply_request_ids.*' => ['integer', 'distinct', 'exists:supply_requests,id'],
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
        ];
    }
}