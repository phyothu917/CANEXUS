<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransportTeamAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'status_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
