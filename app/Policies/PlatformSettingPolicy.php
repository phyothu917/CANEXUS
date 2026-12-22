<?php

namespace App\Policies;

use App\Models\PlatformSetting;
use App\Models\User;

class PlatformSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageSettings($user);
    }

    public function update(User $user, PlatformSetting $setting): bool
    {
        return $this->canManageSettings($user);
    }

    public function delete(User $user, PlatformSetting $setting): bool
    {
        return $this->canManageSettings($user);
    }

    private function canManageSettings(User $user): bool
    {
        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

        return $roleName === 'super-admin'
            && $user->can('manage platform settings');
    }
}
