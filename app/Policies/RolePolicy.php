<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }

    public function view(User $user, Role $role): bool
    {
        return $role->guard_name === 'web'
            && AdminDashboardAccess::isSuperAdmin($user);
    }

    public function create(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->guard_name !== 'web'
            || ! AdminDashboardAccess::isSuperAdmin($user)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role);
    }
}
