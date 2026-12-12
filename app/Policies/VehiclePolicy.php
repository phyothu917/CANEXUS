<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;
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
        return strtolower($user->role?->name ?? '') === 'driver';
    }
}
