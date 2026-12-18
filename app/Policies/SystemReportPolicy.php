<?php

namespace App\Policies;

use App\Models\SystemReport;
use App\Models\User;

class SystemReportPolicy
{
    public function viewAny(User $user): bool
    {
        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

        return $roleName === 'super-admin'
            && $user->can('view reports analytics');
    }

    public function view(User $user, SystemReport $report): bool
    {
        return $this->viewAny($user);
    }
}
