<?php

namespace App\Support;

use App\Models\Factory;
use App\Models\FactoryCostSetting;
use App\Models\FactoryMembership;
use App\Models\Township;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class FactoryCostSettingAccess
{
    public function factoriesFor(User $user): Collection
    {
        if ($user->can('manage factory directory')) {
            return Factory::query()
                ->orderBy('name')
                ->get();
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
        return $this->factoriesFor($user)->modelKeys();
    }

    public function townshipChoicesFor(User $user, ?int $factoryId = null): array
    {
        $factoryIds = $this->factoryIdsFor($user);

        if ($factoryId !== null) {
            $factoryIds = array_values(array_intersect($factoryIds, [$factoryId]));
        }

        if ($factoryIds === []) {
            return [];
        }

        $includeFactoryName = count($factoryIds) > 1;
        $townships = Township::query()
            ->select([
                'townships.*',
                'factory_procurement_areas.factory_id as factory_id',
                'factories.name as factory_name',
            ])
            ->join('districts', 'districts.id', '=', 'townships.district_id')
            ->join(
                'factory_procurement_areas',
                'factory_procurement_areas.region_id',
                '=',
                'districts.region_id'
            )
            ->join('factories', 'factories.id', '=', 'factory_procurement_areas.factory_id')
            ->whereIn('factory_procurement_areas.factory_id', $factoryIds)
            ->where('factory_procurement_areas.is_active', true)
            ->where('factories.is_active', true)
            ->with('district.region')
            ->orderBy('factories.name')
            ->orderBy('townships.name')
            ->get();

        return $townships->map(fn (Township $township) => [
            'value' => $township->factory_id . ':' . $township->id,
            'factory_id' => (int) $township->factory_id,
            'township_id' => (int) $township->id,
            'label' => implode(' · ', array_filter([
                $township->name,
                $township->district?->region?->name,
                $includeFactoryName ? $township->factory_name : null,
            ])),
        ])->all();
    }

    public function canManageAny(User $user): bool
    {
        return $user->can('manage factory directory')
            || $this->factoryIdsFor($user) !== [];
    }

    public function canManageSetting(User $user, FactoryCostSetting $setting): bool
    {
        return $user->can('manage factory directory')
            || in_array((int) $setting->factory_id, $this->factoryIdsFor($user), true);
    }
}
