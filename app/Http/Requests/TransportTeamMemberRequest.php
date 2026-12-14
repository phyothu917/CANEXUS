<?php

namespace App\Http\Requests;

use App\Models\TransportTeam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransportTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $teamId = filter_var($this->input('transport_team_id'), FILTER_VALIDATE_INT);
        $user = $this->user();

        if ($teamId === false || $user === null) {
            return $user !== null;
        }

        return Gate::forUser($user)->allows('manageTeam', [TransportTeam::class, $teamId]);
    }

    public function rules(): array
    {
        $teamFactoryId = TransportTeam::query()
            ->whereKey($this->input('transport_team_id'))
            ->value('factory_id');
        $memberId = $this->route('id');

        return [
            'transport_team_id' => [
                'required',
                'integer',
                Rule::exists('transport_teams', 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'status_id' => ['sometimes', 'required', 'integer', 'exists:master_data_items,id'],
        ];
    }
}
