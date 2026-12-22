<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

        return $roleName === 'super-admin'
            && $user->can('view activity logs');
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $this->viewAny($user);
    }
}
