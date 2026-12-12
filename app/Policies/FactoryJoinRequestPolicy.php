<?php

namespace App\Policies;

use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\User;

class FactoryJoinRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $user->role?->name === 'factory_account'
            || (
                $this->create($user)
                && ! $user->factoryMemberships()
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->exists()
            );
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
            strtolower($user->role?->name ?? ''),
            [
                'factory_manager',
                'warehouse',
                'transport_leader',
                'driver',
            ],
            true
        );
    }

    public function review(
        User $user,
        FactoryJoinRequest $factoryJoinRequest
    ): bool {
        return $user->role?->name === 'factory_account'
            && $factoryJoinRequest->status === FactoryJoinRequest::STATUS_PENDING
            && $factoryJoinRequest->factory?->user_id === $user->id;
    }

    public function update(
        User $user,
        FactoryJoinRequest $factoryJoinRequest
    ): bool {
        return $this->review($user, $factoryJoinRequest);
    }

    public function cancel(
        User $user,
        FactoryJoinRequest $factoryJoinRequest
    ): bool {
        return $factoryJoinRequest->status === FactoryJoinRequest::STATUS_PENDING
            && $factoryJoinRequest->user_id === $user->id;
    }

    public function delete(
        User $user,
        FactoryJoinRequest $factoryJoinRequest
    ): bool {
        return $this->cancel($user, $factoryJoinRequest);
    }
}
