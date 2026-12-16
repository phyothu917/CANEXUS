<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\User;

class FactoryReportPolicy
{
    public function viewAny(User $user): bool
    {
        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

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
}
