<?php

namespace App\Support;

use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class PaymentAccess
{
    public function factoriesFor(User $user): Collection
    {
        if ($user->can('manage factory directory')) {
            return Factory::query()->orderBy('name')->get();
        }

        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        if ($roleName === 'factory_manager') {
            return Factory::query()
                ->where('is_active', true)
                ->whereHas('memberships', fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->where('status', FactoryMembership::STATUS_ACTIVE))
                ->orderBy('name')
                ->get();
        }

        return new Collection();
    }

    public function factoryIdsFor(User $user): array
    {
        return array_map('intval', $this->factoriesFor($user)->modelKeys());
    }

    public function canManageAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $this->factoryIdsFor($user) !== [];
    }

    public function canManageFactory(User $user, int $factoryId): bool
    {
        return in_array($factoryId, $this->factoryIdsFor($user), true);
    }

    public function canManagePayment(User $user, Payment $payment): bool
    {
        return $this->canManageFactory($user, (int) $payment->factory_id);
    }
}
