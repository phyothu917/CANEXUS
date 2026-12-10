<?php

namespace App\Policies;

use App\Models\Factory;
use App\Models\User;

class FactoryPolicy
{
    protected function canManageFactories(User $user): bool
    {
        return $user->can('manage factory directory');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManageFactories($user)
            || $user->role?->name === 'factory_account';
    }

    public function view(User $user, Factory $factory): bool
    {
        return $this->canManageFactories($user)
            || (
                $user->role?->name === 'factory_account'
                && $factory->user_id === $user->id
            );
    }

    public function create(User $user): bool
    {
        return $this->canManageFactories($user)
            || (
                $user->role?->name === 'factory_account'
                && !$user->factory()->exists()
            );
    }

    public function update(User $user, Factory $factory): bool
    {
        return $this->canManageFactories($user)
            || (
                $user->role?->name === 'factory_account'
                && $factory->user_id === $user->id
            );
    }

    public function delete(User $user, Factory $factory): bool
    {
        return false;
    }
}
