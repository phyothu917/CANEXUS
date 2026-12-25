<?php

namespace Tests\Unit\Models;

use App\Models\FactoryCostSetting;
use Tests\TestCase;

class FactoryCostSettingTest extends TestCase
{
    public function test_legacy_distance_methods_are_calculated_per_ton(): void
    {
        foreach ([
            FactoryCostSetting::METHOD_PER_MILE,
            FactoryCostSetting::METHOD_PER_TON_MILE,
        ] as $method) {
            $setting = new FactoryCostSetting([
                'calculation_method' => $method,
            ]);

            $this->assertSame(
                FactoryCostSetting::METHOD_PER_TON,
                $setting->effectiveCalculationMethod()
            );
        }
    }

    public function test_per_trip_method_is_preserved(): void
    {
        $setting = new FactoryCostSetting([
            'calculation_method' => FactoryCostSetting::METHOD_PER_TRIP,
        ]);

        $this->assertSame(
            FactoryCostSetting::METHOD_PER_TRIP,
            $setting->effectiveCalculationMethod()
        );
    }

    public function test_add_cost_setting_form_only_offers_transport_and_labor(): void
    {
        $this->withViewErrors([]);

        $this->view('FactoryCostSetting._form', [
            'setting' => null,
            'townshipChoices' => [],
        ])
            ->assertDontSee('>Cane price</option>', false)
            ->assertSee('value="transport"', false)
            ->assertSee('value="labor"', false)
            ->assertSee('per_ton', false)
            ->assertDontSee('value="per_trip"', false);
    }
}
