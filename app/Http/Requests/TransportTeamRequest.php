<?php

namespace App\Http\Requests;

use App\Models\FactoryMembership;
use App\Models\User;
use App\Models\TransportTeam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransportTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $factoryId = filter_var($this->input('factory_id'), FILTER_VALIDATE_INT);
        $user = $this->user();

        if ($factoryId === false || $user === null) {
            return $user !== null;
        }

        return Gate::forUser($user)->allows('manageFactory', [TransportTeam::class, $factoryId]);
    }

    public function rules(): array
    {
        $factoryId = $this->input('factory_id');
        $teamId = $this->route('id');

        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('transport_teams', 'name')
                    ->where('factory_id', $factoryId)
                    ->ignore($teamId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'leader_membership_id' => [
                'required',
                'integer',
                Rule::exists('factory_memberships', 'id')
                    ->where('factory_id', $factoryId)
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->where(function ($query) {
                        $query->whereIn(
                            'user_id',
                            User::query()
                                ->whereHas('role', fn ($roleQuery) => $roleQuery->where('name', 'transport_leader'))
                                ->select('id')
                        );
                    }),
            ],
            'status_id' => ['sometimes', 'required', 'integer', 'exists:master_data_items,id'],
        ];
    }
}
