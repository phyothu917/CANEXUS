<?php

namespace App\Policies;

use App\Models\FactoryMembership;
use App\Models\SupplyRequest;
use App\Models\User;

class SupplyRequestPolicy
{
    public function viewAny(User $user): bool
    {
        if ($this->isFarmer($user)) {
            return true;
        }

        $roleName = strtolower($user->role?->name ?? '');

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->exists();
        }

        if ($roleName === 'factory_manager') {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->exists();
        }

        return false;
    }

    public function view(User $user, SupplyRequest $supplyRequest): bool
    {
        return (
            $this->isFarmer($user)
            && (int) $supplyRequest->farmer_id === (int) $user->id
        ) || $this->factoryOwnsRequest($user, $supplyRequest);
    }

    public function create(User $user): bool
    {
        return $this->isFarmer($user);
    }

    public function cancel(User $user, SupplyRequest $supplyRequest): bool
    {
        return $this->view($user, $supplyRequest)
            && $supplyRequest->statusItem?->key === 'pending';
    }

    public function cancelRemainingQuantity(User $user, SupplyRequest $supplyRequest): bool
    {
        return $supplyRequest->statusItem?->key === 'accepted'
            && $this->factoryOwnsRequest($user, $supplyRequest);
    }

    public function accept(User $user, SupplyRequest $supplyRequest): bool
    {
        return $this->canReviewPendingRequest($user, $supplyRequest);
    }

    public function reject(User $user, SupplyRequest $supplyRequest): bool
    {
        return $this->canReviewPendingRequest($user, $supplyRequest);
    }

    private function isFarmer(User $user): bool
    {
        return strtolower($user->role?->name ?? '') === 'user';
    }

    private function canReviewPendingRequest(User $user, SupplyRequest $supplyRequest): bool
    {
        if ($supplyRequest->statusItem?->key !== 'pending') {
            return false;
        }

        return $this->factoryOwnsRequest($user, $supplyRequest);
    }

    private function factoryOwnsRequest(User $user, SupplyRequest $supplyRequest): bool
    {
        $roleName = strtolower($user->role?->name ?? '');

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->whereKey($supplyRequest->factory_id)
                ->where('is_active', true)
                ->exists();
        }

        if ($roleName === 'factory_manager') {
            $membership = $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->first();

            return (int) $membership?->factory_id === (int) $supplyRequest->factory_id;
        }

        return false;
    }
}
