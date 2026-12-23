<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\User;

class DeliveryRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageWarehouse($user);
    }

    public function viewStockIn(User $user): bool
    {
        return $this->canManageWarehouse($user)
            || $this->canViewFactoryDeliveryData($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageWarehouse($user);
    }

    public function cancel(User $user): bool
    {
        return $this->canManageWarehouse($user);
    }

    public function markArrived(User $user): bool
    {
        return $this->canManageWarehouse($user);
    }

    public function viewFactoryDeliveryRecords(User $user): bool
    {
        return $this->canViewFactoryDeliveryData($user);
    }

    public function viewFactoryWeighingRecords(User $user): bool
    {
        return $this->canViewFactoryDeliveryData($user);
    }

    private function canViewFactoryDeliveryData(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower($activeRole?->name ?? $user->role?->name ?? '');

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->exists();
        }

        return $roleName === 'factory_manager'
            && $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->exists();
    }

    private function canManageWarehouse(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower($activeRole?->name ?? $user->role?->name ?? '');

        return $roleName === 'warehouse'
            && $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->exists();
    }
}
