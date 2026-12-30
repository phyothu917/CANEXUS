<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\FactoryMembership;
use App\Models\TransportTeamMember;
use Illuminate\Database\Eloquent\Model;

class VehiclePolicy extends TransportManagementPolicy
{
    public function update(User $user, Model $resource): bool
    {
        return ! $this->isDriver($user) && parent::update($user, $resource);
    }

    public function delete(User $user, Model $resource): bool
    {
        return ! $this->isDriver($user) && parent::delete($user, $resource);
    }

    private function isDriver(User $user): bool
    {
        return TransportTeamMember::query()
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->whereHas('factoryMembership', fn ($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->exists();
    }
}
