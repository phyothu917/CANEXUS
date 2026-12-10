<?php

namespace App\Policies;

use App\Models\FactoryJoinRequest;
use App\Models\User;

class FactoryJoinRequestPolicy
{
    /**
     * System Admin can monitor all applications.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('manage factory directory');
    }

    /**
     * System Admin can view application details.
     */
    public function view(User $user, FactoryJoinRequest $factoryJoinRequest): bool
    {
        return $user->can('manage factory directory');
    }

    /**
     * Eligible factory staff can submit applications.
     */
    public function create(User $user): bool
    {
        return in_array(
            $user->role?->name,
            [
                'factory_manager',
                'warehouse',
                'transport_leader',
                'driver',
            ],
            true
        );
    }
}
