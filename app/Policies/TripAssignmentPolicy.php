<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\TransportTeam;
use App\Models\TripAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

class TripAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(strtolower($user->role?->name ?? ''), [
            'factory_account',
            'factory_manager',
            'transport_leader',
            'warehouse',
        ], true);
    }

    public function view(User $user, TripAssignment $trip): bool
    {
        $roleName = strtolower($user->role?->name ?? '');

        if ($roleName === 'transport_leader') {
            return $this->ledTeamIds($user)->contains((int) $trip->transport_team_id);
        }

        if (in_array($roleName, ['factory_account', 'factory_manager', 'warehouse'], true)) {
            return app(\App\Contracts\TripAssignmentInterface::class)
                ->scopedTrips($user)
                ->whereKey($trip->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return strtolower($user->role?->name ?? '') === 'transport_leader'
            && $this->ledTeamIds($user)->isNotEmpty();
    }

    public function update(User $user, TripAssignment $trip): bool
    {
        $roleName = strtolower($user->role?->name ?? '');

        if ($roleName === 'warehouse') {
            return false;
        }

        if (
            $roleName === 'transport_leader'
            && in_array($trip->status?->key, ['in_transit', 'arrived'], true)
        ) {
            return false;
        }

        return $this->create($user) && $this->view($user, $trip);
    }

    public function assignStatus(User $user, TripAssignment $trip): bool
    {
        return $this->update($user, $trip);
    }

    private function ledTeamIds(User $user): Collection
    {
        return TransportTeam::query()
            ->whereHas('leaderMembership', fn ($query) => $query
                ->where('user_id', $user->id)
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->pluck('id');
    }
}
