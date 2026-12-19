<?php

namespace App\Support;

use App\Models\Factory;
use Illuminate\Support\Collection;

class RegistrationFactoryOptions
{
    public static function active(): Collection
    {
        return Factory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->with([
                'address.street.ward.township.district.region',
                'address.ward.township.district.region',
                'address.township.district.region',
                'procurementAreas' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with('region'),
            ])
            ->get(['id', 'name'])
            ->map(function (Factory $factory): array {
                $address = $factory->address;
                $township = $address?->street?->ward?->township
                    ?? $address?->ward?->township
                    ?? $address?->township;
                $region = $factory->procurementAreas->first()?->region
                    ?? $township?->district?->region;

                return [
                    'id' => (string) $factory->id,
                    'code' => 'F-'.$factory->id,
                    'name' => $factory->name,
                    'region' => $region?->name ?? '',
                    'township' => $township?->name ?? '',
                    'badge' => str_contains(strtolower($factory->name), 'demo')
                        ? 'Demo'
                        : 'Active',
                ];
            });
    }
}
