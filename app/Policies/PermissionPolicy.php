<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }

    public function view(User $user, Permission $permission): bool
    {
        return $permission->guard_name === 'web'
            && AdminDashboardAccess::isSuperAdmin($user);
    }

    public function create(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }

    public function update(User $user, Permission $permission): bool
    {
        return $permission->guard_name === 'web'
            && AdminDashboardAccess::isSuperAdmin($user);
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $this->update($user, $permission);
    }
}
