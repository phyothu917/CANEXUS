<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\User;

class FactoryMembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $user->role?->name === 'factory_account';
    }

    public function view(
        User $user,
        FactoryMembership $factoryMembership
    ): bool {
        return $user->can('manage factory directory')
            || (
                $user->role?->name === 'factory_account'
                && $factoryMembership->factory?->user_id === $user->id
            );
    }
}
