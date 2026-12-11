<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\ProcurementSeason;
use App\Models\User;

class ProcurementSeasonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $user->role?->name === 'factory_account'
            || (
                $user->role?->name === 'factory_manager'
                && $user->factoryMemberships()
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->exists()
            );
    }

    public function view(User $user, ProcurementSeason $season): bool
    {
        return $this->ownsSeason($user, $season);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ProcurementSeason $season): bool
    {
        return $this->ownsSeason($user, $season);
    }

    public function delete(User $user, ProcurementSeason $season): bool
    {
        return $this->ownsSeason($user, $season);
    }

    private function ownsSeason(User $user, ProcurementSeason $season): bool
    {
        if ($user->can('manage factory directory')) {
            return true;
        }

        if ($user->role?->name === 'factory_account') {
            return $user->factory()->whereKey($season->factory_id)->exists();
        }

        if ($user->role?->name === 'factory_manager') {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->where('factory_id', $season->factory_id)
                ->exists();
        }

        return false;
    }
}
