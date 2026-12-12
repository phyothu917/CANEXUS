<?php

namespace App\Http\Requests;

use App\Models\TransportTeam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransportTeamAreaRequest extends FormRequest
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
        $areaId = $this->route('id');

        return [
            'transport_team_id' => [
                'required',
                'integer',
                Rule::exists('transport_teams', 'id'),
            ],
            'township_id' => [
                'required',
                'integer',
                Rule::exists('factory_procurement_distances', 'township_id')
                    ->where('factory_id', $teamFactoryId)
                    ->where('is_active', true),
                Rule::unique('transport_team_areas', 'township_id')
                    ->where('transport_team_id', $this->input('transport_team_id'))
                    ->ignore($areaId),
            ],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
