<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\FactoryProcurementArea;
use App\Models\User;

class FactoryProcurementAreaPolicy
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

    public function view(User $user, FactoryProcurementArea $area): bool
    {
        return $this->ownsArea($user, $area);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, FactoryProcurementArea $area): bool
    {
        return $this->ownsArea($user, $area);
    }

    public function delete(User $user, FactoryProcurementArea $area): bool
    {
        return $this->ownsArea($user, $area);
    }

    private function ownsArea(User $user, FactoryProcurementArea $area): bool
    {
        if ($user->can('manage factory directory')) {
            return true;
        }

        if ($user->role?->name === 'factory_account') {
            return $user->factory()->whereKey($area->factory_id)->exists();
        }

        if ($user->role?->name === 'factory_manager') {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->where('factory_id', $area->factory_id)
                ->exists();
        }

        return false;
    }
}
