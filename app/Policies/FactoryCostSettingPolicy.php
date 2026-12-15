<?php

namespace App\Policies;

use App\Models\FactoryCostSetting;
use App\Models\User;
use App\Support\FactoryCostSettingAccess;

class FactoryCostSettingPolicy
{
    public function __construct(private readonly FactoryCostSettingAccess $access)
    {
    }

    public function viewAny(User $user): bool
    {
        return $this->access->canManageAny($user);
    }

    public function view(User $user, FactoryCostSetting $setting): bool
    {
        return $this->access->canManageSetting($user, $setting);
    }

    public function create(User $user): bool
    {
        return $this->access->canManageAny($user);
    }

    public function update(User $user, FactoryCostSetting $setting): bool
    {
        return $this->access->canManageSetting($user, $setting);
    }

    public function delete(User $user, FactoryCostSetting $setting): bool
    {
        return $this->access->canManageSetting($user, $setting)
            && ! $setting->deliveryPayableCosts()->exists();
    }
}
