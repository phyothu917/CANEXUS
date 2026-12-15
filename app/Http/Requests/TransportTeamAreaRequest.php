<?php

namespace App\Http\Requests;

use App\Models\TransportTeam;
use App\Models\FactoryProcurementArea;
use App\Models\FactoryProcurementDistance;
use App\Models\Township;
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
                Rule::exists('townships', 'id'),
                Rule::unique('transport_team_areas', 'township_id')
                    ->where('transport_team_id', $this->input('transport_team_id'))
                    ->ignore($areaId),
            ],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $teamFactoryId = TransportTeam::query()
                ->whereKey($this->input('transport_team_id'))
                ->value('factory_id');
            $townshipId = (int) $this->input('township_id');

            if (! $teamFactoryId || ! $townshipId) {
                return;
            }

            $hasProcurementDistance = FactoryProcurementDistance::query()
                ->where('factory_id', $teamFactoryId)
                ->where('township_id', $townshipId)
                ->where('is_active', true)
                ->exists();

            $regionIds = FactoryProcurementArea::query()
                ->where('factory_id', $teamFactoryId)
                ->where('is_active', true)
                ->pluck('region_id');

            $belongsToProcurementArea = Township::query()
                ->whereKey($townshipId)
                ->whereHas('district', fn ($query) => $query
                    ->whereIn('region_id', $regionIds))
                ->exists();

            if (! $hasProcurementDistance && ! $belongsToProcurementArea) {
                $validator->errors()->add(
                    'township_id',
                    'This township is not in the factory procurement areas.'
                );
            }
        });
    }
}
