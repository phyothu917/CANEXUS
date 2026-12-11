<?php

namespace App\Policies;

use App\Models\FactoryJoinRequest;
use App\Models\User;

class FactoryJoinRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $user->role?->name === 'factory_account';
    }

    public function view(
        User $user,
        FactoryJoinRequest $factoryJoinRequest
    ): bool {
        return $user->can('manage factory directory')
            || (
                $user->role?->name === 'factory_account'
                && $factoryJoinRequest->factory?->user_id === $user->id
            );
    }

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
