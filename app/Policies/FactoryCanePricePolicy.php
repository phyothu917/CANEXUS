<?php

namespace App\Policies;

use App\Models\FactoryCanePrice;
use App\Models\FactoryMembership;
use App\Models\User;

class FactoryCanePricePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, FactoryCanePrice $price): bool
    {
        return $this->ownsPrice($user, $price);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, FactoryCanePrice $price): bool
    {
        return $this->ownsPrice($user, $price);
    }

    public function delete(User $user, FactoryCanePrice $price): bool
    {
        return $this->ownsPrice($user, $price);
    }

    private function canManage(User $user): bool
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

    private function ownsPrice(User $user, FactoryCanePrice $price): bool
    {
        $factoryId = $price->procurementSeason?->factory_id;

        if ($user->can('manage factory directory')) {
            return true;
        }

        if ($user->role?->name === 'factory_account') {
            return $factoryId !== null
                && $user->factory()->whereKey($factoryId)->exists();
        }

        if ($user->role?->name === 'factory_manager') {
            return $factoryId !== null
                && $user->factoryMemberships()
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->where('factory_id', $factoryId)
                    ->exists();
        }

        return false;
    }
}
