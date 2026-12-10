<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransportTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'leader_membership_id' => ['nullable', 'integer', 'exists:factory_memberships,id'],
            'status_id' => ['required', 'integer'],
        ];
    }
}
