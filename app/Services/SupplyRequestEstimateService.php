<?php

namespace App\Services;

use App\Contracts\FactoryCanePriceInterface;
use App\Models\Factory;
use App\Models\FactoryCostSetting;
use App\Models\FactoryProcurementArea;
use App\Models\FactoryProcurementDistance;
use App\Models\Township;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class SupplyRequestEstimateService
{
    public const MISSING_DISTANCE_MESSAGE = 'No active procurement distance is configured for this township.';

    public function __construct(
        private readonly FactoryCanePriceInterface $factoryCanePrices
    ) {}

    /**
     * Calculate a farmer's estimated amount to receive.
     */
    public function calculate(
        Factory $factory,
        Township $township,
        float $requestedQuantity,
        string $estimateDate,
        float $otherDeductions = 0,
        ?int $estimatedTrips = null
    ): array {
        if (!$factory->is_active) {
            throw ValidationException::withMessages([
                'factory_id' => 'This factory is currently inactive.',
            ]);
        }

        if ($requestedQuantity <= 0) {
            throw ValidationException::withMessages([
                'requested_quantity' => 'Requested quantity must be greater than zero.',
            ]);
        }

        if ($otherDeductions < 0) {
            throw ValidationException::withMessages([
                'other_deductions' => 'Other deductions cannot be negative.',
            ]);
        }

        if ($estimatedTrips !== null && $estimatedTrips < 1) {
            throw ValidationException::withMessages([
                'estimated_trips' => 'Estimated trips must be at least one.',
            ]);
        }

        $date = Carbon::parse($estimateDate)->toDateString();

        // 1. Check whether the township belongs to a valid district
        // within an active procurement region of the selected factory.
        $regionId = $township->district?->region_id;

        if (!$regionId) {
            throw ValidationException::withMessages([
                'township_id' => 'The selected township is not linked to a valid district and region.',
            ]);
        }

        $eligibleRegion = FactoryProcurementArea::query()
            ->where('factory_id', $factory->id)
            ->where('region_id', $regionId)
            ->where('is_active', true)
            ->exists();

        if (!$eligibleRegion) {
            throw ValidationException::withMessages([
                'township_id' => 'This township is outside the factory procurement areas.',
            ]);
        }

        // 2. Retrieve the township distance when one is configured.
        $distanceSetting = FactoryProcurementDistance::query()
            ->where('factory_id', $factory->id)
            ->where('township_id', $township->id)
            ->where('is_active', true)
            ->first();

        $distanceMiles = $distanceSetting
            ? (float) $distanceSetting->distance_miles
            : null;

        // 3. Retrieve effective cost settings.
        $canePrice = $this->factoryCanePrices->findEffectiveForFactory(
            (int) $factory->id,
            Carbon::parse($date)
        );

        if (! $canePrice) {
            throw ValidationException::withMessages([
                'cost_settings' => "No factory procurement cane price is available for {$township->name} on {$date}.",
            ]);
        }

        $transport = $this->getEffectiveSetting(
            $factory,
            $township,
            FactoryCostSetting::TYPE_TRANSPORT,
            $date
        );

        $labor = $this->getEffectiveSetting(
            $factory,
            $township,
            FactoryCostSetting::TYPE_LABOR,
            $date
        );

        $currency = 'MMK';
        $settingCurrencies = array_unique([
            $currency,
            strtoupper(trim((string) $transport->currency)),
            strtoupper(trim((string) $labor->currency)),
        ]);

        if (count($settingCurrencies) !== 1) {
            throw ValidationException::withMessages([
                'cost_settings' => 'The effective cane, transport, and labor settings must use the same currency to calculate an estimate.',
            ]);
        }

        // 4. Validate calculation methods.
        $transportMethods = [
            FactoryCostSetting::METHOD_PER_TON,
            FactoryCostSetting::METHOD_PER_MILE,
            FactoryCostSetting::METHOD_PER_TON_MILE,
            FactoryCostSetting::METHOD_PER_TRIP,
        ];

        if (!in_array($transport->calculation_method, $transportMethods, true)) {
            throw ValidationException::withMessages([
                'transport' => 'The configured transport calculation method is not supported.',
            ]);
        }

        $laborMethods = [
            FactoryCostSetting::METHOD_PER_TON,
            FactoryCostSetting::METHOD_PER_TRIP,
        ];

        if (!in_array($labor->calculation_method, $laborMethods, true)) {
            throw ValidationException::withMessages([
                'labor' => 'The configured labor calculation method is not supported.',
            ]);
        }

        $distanceDependentMethods = [
            FactoryCostSetting::METHOD_PER_MILE,
            FactoryCostSetting::METHOD_PER_TON_MILE,
        ];

        if (
            $distanceMiles === null
            && in_array($transport->calculation_method, $distanceDependentMethods, true)
        ) {
            throw ValidationException::withMessages([
                'township_id' => self::MISSING_DISTANCE_MESSAGE,
            ]);
        }

        // 5. Calculate gross cane amount.
        $canePriceRate = (float) $canePrice->price_per_ton;

        $grossAmount = round(
            $requestedQuantity * $canePriceRate,
            2
        );

        // 6. Calculate estimated transport cost.
        $transportRate = (float) $transport->rate;
        $transportMethod = $transport->calculation_method;
        $distanceForCalculation = $distanceMiles ?? 0.0;

        $transportCost = match ($transportMethod) {
            FactoryCostSetting::METHOD_PER_TON =>
            $requestedQuantity * $transportRate,

            FactoryCostSetting::METHOD_PER_MILE =>
            $distanceForCalculation * $transportRate,

            FactoryCostSetting::METHOD_PER_TON_MILE =>
            $requestedQuantity * $distanceForCalculation * $transportRate,

            FactoryCostSetting::METHOD_PER_TRIP =>
            $estimatedTrips !== null
                ? $estimatedTrips * $transportRate
                : 0,

            default => 0,
        };

        $transportCost = round($transportCost, 2);

        // 7. Calculate estimated labor cost.
        $laborRate = (float) $labor->rate;
        $laborMethod = $labor->calculation_method;

        $laborCost = match ($laborMethod) {
            FactoryCostSetting::METHOD_PER_TON =>
            $requestedQuantity * $laborRate,

            FactoryCostSetting::METHOD_PER_TRIP =>
            $estimatedTrips !== null
                ? $estimatedTrips * $laborRate
                : 0,

            default => 0,
        };

        $laborCost = round($laborCost, 2);

        // 8. Calculate estimated amount to receive.
        $netAmount = round(
            $grossAmount
                - $transportCost
                - $laborCost
                - $otherDeductions,
            2
        );

        $warnings = [];

        if (
            $transportMethod === FactoryCostSetting::METHOD_PER_TRIP
            && $estimatedTrips === null
        ) {
            $warnings[] = 'Transport cost is excluded because the estimated trip count is not available.';
        }

        if (
            $laborMethod === FactoryCostSetting::METHOD_PER_TRIP
            && $estimatedTrips === null
        ) {
            $warnings[] = 'Labor cost is excluded because the estimated trip count is not available.';
        }

        // 9. Return calculation results and database snapshots.
        return [
            'currency' => $currency,

            'requested_quantity' => $requestedQuantity,

            'distance_miles' => $distanceMiles,

            'cane_price_per_ton' => $canePriceRate,
            'gross_amount' => $grossAmount,

            'transport_method' => $transportMethod,
            'transport_rate' => $transportRate,
            'transport_cost' => $transportCost,

            'labor_method' => $laborMethod,
            'labor_rate' => $laborRate,
            'labor_cost' => $laborCost,

            'other_deductions' => round($otherDeductions, 2),

            'net_amount' => $netAmount,

            'estimated_trips' => $estimatedTrips,

            'warnings' => $warnings,

            'snapshot' => [
                'estimated_distance_miles' => $distanceMiles,
                'estimated_currency' => $currency,
                'estimated_cane_price_per_ton' => $canePriceRate,
                'estimated_transport_cost_method' => $transportMethod,
                'estimated_transport_rate' => $transportRate,
                'estimated_transport_cost' => $transportCost,
                'estimated_labor_cost_method' => $laborMethod,
                'estimated_labor_rate' => $laborRate,
                'estimated_labor_cost' => $laborCost,
                'estimated_other_deductions' => round($otherDeductions, 2),
                'estimated_gross_amount' => $grossAmount,
                'estimated_net_amount' => $netAmount,
            ],
        ];
    }

    /**
     * Retrieve the latest active cost setting effective on the given date.
     */
    private function getEffectiveSetting(
        Factory $factory,
        Township $township,
        string $costType,
        string $date
    ): FactoryCostSetting {
        $query = FactoryCostSetting::query()
            ->where('factory_id', $factory->id)
            ->where('cost_type', $costType)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $date);
            });

        $hasTownshipSettings = FactoryCostSetting::query()
            ->where('factory_id', $factory->id)
            ->where('township_id', $township->id)
            ->where('cost_type', $costType)
            ->where('is_active', true)
            ->exists();

        $setting = (clone $query)
            ->where('township_id', $hasTownshipSettings ? $township->id : null)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        if (!$setting) {
            throw ValidationException::withMessages([
                'cost_settings' => "No effective {$costType} setting is available for {$township->name} on {$date}.",
            ]);
        }

        return $setting;
    }
}
