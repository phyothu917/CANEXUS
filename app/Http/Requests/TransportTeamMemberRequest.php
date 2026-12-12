<?php

namespace App\Http\Requests;

use App\Models\FactoryMembership;
use App\Models\TransportTeam;
use App\Models\User;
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
            'factory_membership_id' => [
                'required',
                'integer',
                Rule::exists('factory_memberships', 'id')
                    ->where('factory_id', $teamFactoryId)
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->where(function ($query) {
                        $query->whereIn(
                            'user_id',
                            User::query()
                                ->whereHas('role', fn ($roleQuery) => $roleQuery->where('name', 'driver'))
                                ->select('id')
                        );
                    }),
                Rule::unique('transport_team_members', 'factory_membership_id')->ignore($memberId),
            ],
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')
                    ->where('factory_id', $teamFactoryId),
                Rule::unique('transport_team_members', 'vehicle_id')->ignore($memberId),
            ],
            'status_id' => ['sometimes', 'required', 'integer', 'exists:master_data_items,id'],
        ];
    }
}
