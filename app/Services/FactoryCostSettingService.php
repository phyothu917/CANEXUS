<?php

namespace App\Services;

use App\Contracts\FactoryCostSettingInterface;
use App\Models\FactoryCostSetting;
use App\Models\Township;
use App\Models\User;
use App\Support\FactoryCostSettingAccess;
use Illuminate\Support\Facades\Auth;

class FactoryCostSettingService extends Common
{
    public function __construct(
        FactoryCostSettingInterface $repository,
        private readonly FactoryCostSettingAccess $access
    ) {
        parent::__construct($repository);
    }

    public function getFormData(?FactoryCostSetting $setting = null): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [
                'townshipChoices' => [],
                'selectedTownshipOption' => null,
                'selectedTownshipLabel' => null,
                'isLegacyGlobalSetting' => false,
            ];
        }

        $townshipChoices = $this->access->townshipChoicesFor(
            $user,
            $setting?->factory_id
        );
        $isLegacyGlobalSetting = $setting !== null && $setting->township_id === null;
        $selectedTownshipOption = $setting?->township_id !== null
            ? $setting->factory_id . ':' . $setting->township_id
            : null;

        if (
            $selectedTownshipOption !== null
            && ! in_array($selectedTownshipOption, array_column($townshipChoices, 'value'), true)
        ) {
            $township = Township::query()
                ->with('district.region')
                ->find($setting->township_id);

            if ($township) {
                $townshipChoices[] = [
                    'value' => $selectedTownshipOption,
                    'factory_id' => (int) $setting->factory_id,
                    'township_id' => (int) $setting->township_id,
                    'label' => implode(' · ', array_filter([
                        $township->name,
                        $township->district?->region?->name,
                        $setting->factory?->name,
                        'not currently in an active procurement area',
                    ])),
                ];
            }
        }

        $selectedChoice = collect($townshipChoices)
            ->firstWhere('value', $selectedTownshipOption);

        return [
            'townshipChoices' => $townshipChoices,
            'selectedTownshipOption' => $selectedTownshipOption,
            'selectedTownshipLabel' => $selectedChoice['label'] ?? $setting?->township?->name,
            'isLegacyGlobalSetting' => $isLegacyGlobalSetting,
        ];
    }
}
