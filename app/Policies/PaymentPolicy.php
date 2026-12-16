<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Support\PaymentAccess;

class PaymentPolicy
{
    public function __construct(private readonly PaymentAccess $access)
    {
    }

    public function viewAny(User $user): bool
    {
        return $this->access->canManageAny($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return (int) $payment->farmer_id === (int) $user->id
            || $this->access->canManagePayment($user, $payment);
    }

    public function create(User $user): bool
    {
        return $this->access->canManageAny($user);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $payment->paymentStatus?->key === 'pending'
            && $this->access->canManagePayment($user, $payment);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }
}
