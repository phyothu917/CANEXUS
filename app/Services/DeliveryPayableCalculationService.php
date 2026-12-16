<?php

namespace App\Services;

use App\Models\DeliveryPayable;
use App\Models\DeliveryPayableCost;
use App\Models\DeliveryRecord;
use App\Models\FactoryCanePrice;
use App\Models\FactoryCostSetting;
use App\Models\FactoryProcurementDistance;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class DeliveryPayableCalculationService
{
    public function createFor(DeliveryRecord $deliveryRecord, User $user): DeliveryPayable
    {
        $deliveryRecord->loadMissing([
            'tripAssignment.supplyRequest.factory',
            'tripAssignment.supplyRequest.township.district',
        ]);

        $existingPayable = DeliveryPayable::query()
            ->where('delivery_record_id', $deliveryRecord->id)
            ->lockForUpdate()
            ->first();

        if ($existingPayable) {
            return $existingPayable;
        }

        $supplyRequest = $deliveryRecord->tripAssignment?->supplyRequest;
        $township = $supplyRequest?->township;
        $weighedAt = $deliveryRecord->weighed_at;
        $netWeight = (float) $deliveryRecord->net_weight_tons;

        if (! $supplyRequest instanceof SupplyRequest || ! $township instanceof Township || ! $weighedAt) {
            throw ValidationException::withMessages([
                'supply_request_id' => 'The weighed delivery is missing its supply request, township, or weigh-in date.',
            ]);
        }

        if ($netWeight <= 0) {
            throw ValidationException::withMessages([
                'supply_request_id' => 'A delivery must have a positive net weight before its payable can be calculated.',
            ]);
        }

        $factoryId = (int) $supplyRequest->factory_id;
        $date = Carbon::parse($weighedAt)->toDateString();
        $canePrice = $this->effectiveCanePrice($factoryId, $weighedAt);
        $transport = $this->effectiveCostSetting(
            $factoryId,
            (int) $township->id,
            FactoryCostSetting::TYPE_TRANSPORT,
            $date
        );
        $labor = $this->effectiveCostSetting(
            $factoryId,
            (int) $township->id,
            FactoryCostSetting::TYPE_LABOR,
            $date
        );

        $currencies = array_unique([
            'MMK',
            strtoupper(trim((string) $transport->currency)),
            strtoupper(trim((string) $labor->currency)),
        ]);

        if (count($currencies) !== 1) {
            throw ValidationException::withMessages([
                'cost_settings' => 'The effective transport and labor settings must use MMK to match the factory procurement cane price.',
            ]);
        }

        $distance = FactoryProcurementDistance::query()
            ->where('factory_id', $factoryId)
            ->where('township_id', $township->id)
            ->where('is_active', true)
            ->first();
        $distanceMiles = $distance ? (float) $distance->distance_miles : null;

        $transportAmount = $this->calculateCost(
            $transport,
            $netWeight,
            $distanceMiles,
            'transport'
        );
        $laborAmount = $this->calculateCost($labor, $netWeight, null, 'labor');
        $grossAmount = round($netWeight * (float) $canePrice->price_per_ton, 2);
        $totalDeductions = round($transportAmount + $laborAmount, 2);
        $netPayable = round($grossAmount - $totalDeductions, 2);

        if ($netPayable < 0) {
            throw ValidationException::withMessages([
                'cost_settings' => 'The effective deductions exceed the weighed cane value. Review the factory cost settings before calculating payment.',
            ]);
        }

        $payable = DeliveryPayable::query()->create([
            'delivery_record_id' => $deliveryRecord->id,
            'factory_cane_price_id' => $canePrice->id,
            'cane_price_per_ton' => $canePrice->price_per_ton,
            'gross_amount' => $grossAmount,
            'total_deductions' => $totalDeductions,
            'net_payable' => $netPayable,
            'currency' => 'MMK',
            'calculated_at' => now(),
            'calculated_by' => $user->id,
        ]);

        $payable->costs()->createMany([
            $this->costSnapshot($transport, $transportAmount, $netWeight, $distanceMiles),
            $this->costSnapshot($labor, $laborAmount, $netWeight, null),
        ]);

        return $payable;
    }

    private function effectiveCanePrice(int $factoryId, Carbon $weighedAt): FactoryCanePrice
    {
        $price = FactoryCanePrice::query()
            ->whereHas('procurementSeason', fn ($query) => $query->where('factory_id', $factoryId))
            ->where('effective_from', '<=', $weighedAt)
            ->where(function ($query) use ($weighedAt) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $weighedAt);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        if (! $price) {
            throw ValidationException::withMessages([
                'cost_settings' => 'No factory procurement cane price was effective on the delivery weigh-in date.',
            ]);
        }

        return $price;
    }

    private function effectiveCostSetting(
        int $factoryId,
        int $townshipId,
        string $costType,
        string $date
    ): FactoryCostSetting {
        $baseQuery = FactoryCostSetting::query()
            ->where('factory_id', $factoryId)
            ->where('cost_type', $costType)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $date);
            });

        $setting = (clone $baseQuery)
            ->where('township_id', $townshipId)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        $setting ??= (clone $baseQuery)
            ->whereNull('township_id')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        if (! $setting) {
            throw ValidationException::withMessages([
                'cost_settings' => "No effective {$costType} setting is available for this township on {$date}.",
            ]);
        }

        return $setting;
    }

    private function calculateCost(
        FactoryCostSetting $setting,
        float $weight,
        ?float $distanceMiles,
        string $costType
    ): float {
        $method = $setting->calculation_method;
        $rate = (float) $setting->rate;

        if ($method === FactoryCostSetting::METHOD_PER_TON) {
            return round($weight * $rate, 2);
        }

        if ($method === FactoryCostSetting::METHOD_PER_TRIP) {
            return round($rate, 2);
        }

        if (
            $costType === 'transport'
            && $method === FactoryCostSetting::METHOD_PER_MILE
            && $distanceMiles !== null
        ) {
            return round($distanceMiles * $rate, 2);
        }

        if (
            $costType === 'transport'
            && $method === FactoryCostSetting::METHOD_PER_TON_MILE
            && $distanceMiles !== null
        ) {
            return round($weight * $distanceMiles * $rate, 2);
        }

        if (
            $costType === 'transport'
            && in_array($method, [
                FactoryCostSetting::METHOD_PER_MILE,
                FactoryCostSetting::METHOD_PER_TON_MILE,
            ], true)
        ) {
            throw ValidationException::withMessages([
                'cost_settings' => 'The effective transport setting requires an active procurement distance for this township.',
            ]);
        }

        throw ValidationException::withMessages([
            'cost_settings' => "The effective {$costType} calculation method is not supported.",
        ]);
    }

    private function costSnapshot(
        FactoryCostSetting $setting,
        float $amount,
        float $weight,
        ?float $distanceMiles
    ): array {
        $method = $setting->calculation_method;
        $basis = match ($method) {
            FactoryCostSetting::METHOD_PER_TON => $weight,
            FactoryCostSetting::METHOD_PER_MILE => $distanceMiles,
            FactoryCostSetting::METHOD_PER_TON_MILE => $distanceMiles === null
                ? null
                : $weight * $distanceMiles,
            FactoryCostSetting::METHOD_PER_TRIP => 1,
            default => null,
        };
        $unit = match ($method) {
            FactoryCostSetting::METHOD_PER_TON => 'ton',
            FactoryCostSetting::METHOD_PER_MILE => 'mile',
            FactoryCostSetting::METHOD_PER_TON_MILE => 'ton-mile',
            FactoryCostSetting::METHOD_PER_TRIP => 'trip',
            default => null,
        };

        return [
            'factory_cost_setting_id' => $setting->id,
            'cost_type' => $setting->cost_type,
            'calculation_method' => $method,
            'calculation_basis' => $basis,
            'calculation_unit' => $unit,
            'rate' => $setting->rate,
            'amount' => $amount,
            'currency' => 'MMK',
        ];
    }
}
