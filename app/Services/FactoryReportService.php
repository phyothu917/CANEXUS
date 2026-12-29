<?php

namespace App\Services;

use App\Models\DeliveryPayable;
use App\Models\DeliveryRecord;
use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\FactoryReport;
use App\Models\ProcurementSeason;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FactoryReportService
{
    private const RELEASED_PAYMENT_STATUSES = ['cancelled', 'failed', 'refunded'];

    public function getModelInstance(): FactoryReport
    {
        return new FactoryReport;
    }

    public function allByRole(string $role): array
    {
        return [];
    }

    public function getIndexData(): array
    {
        return $this->reportViewData(request());
    }

    public function reportViewData(Request $request): array
    {
        $request->validate([
            'season_id' => ['nullable', 'integer'],
        ]);

        $factory = $this->factoryFor($request);
        $seasons = $factory->procurementSeasons()
            ->orderByDesc('starting_date')
            ->orderByDesc('id')
            ->get();
        $season = $this->selectedSeason($request, $seasons);

        return [
            'factory' => $factory,
            'seasons' => $seasons,
            'season' => $season,
            'report' => $this->reportData($factory, $season),
        ];
    }

    private function factoryFor(Request $request): Factory
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $roleName = strtolower(
            $request->attributes->get('activeRole')?->name
                ?? $user->role?->name
                ?? ''
        );

        if ($roleName === 'factory_account') {
            $factory = $user->factory()->where('is_active', true)->first();
        } elseif ($roleName === 'factory_manager') {
            $factory = $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
                ->with('factory')
                ->latest()
                ->first()
                ?->factory;
        } else {
            abort(403);
        }

        abort_unless($factory instanceof Factory, 403);

        return $factory;
    }

    private function selectedSeason(Request $request, Collection $seasons): ?ProcurementSeason
    {
        $seasonId = $request->query('season_id');

        if ($seasonId !== null) {
            $season = $seasons->firstWhere('id', (int) $seasonId);
            abort_unless($season instanceof ProcurementSeason, 404);

            return $season;
        }

        return $seasons->first(
            fn (ProcurementSeason $season) => $season->procurementStatus() === ProcurementSeason::STATUS_OPEN
        ) ?? $seasons->first();
    }

    private function reportData(Factory $factory, ?ProcurementSeason $season): array
    {
        $requestQuery = $factory->supplyRequests()
            ->when($season, fn (Builder $query) => $query->where('procurement_season_id', $season->id));
        $requests = (clone $requestQuery)->with('statusItem')->get();
        $statuses = [
            'accepted' => 0,
            'pending' => 0,
            'rejected' => 0,
            'cancelled' => 0,
        ];

        foreach ($requests as $supplyRequest) {
            $statusKey = $supplyRequest->statusItem?->key;

            if (array_key_exists($statusKey, $statuses)) {
                $statuses[$statusKey]++;
            }
        }

        $acceptedQuantity = $season
            ? $season->consumedCapacityTons()
            : (float) $factory->procurementSeasons()
                ->get()
                ->sum(fn (ProcurementSeason $factorySeason) => $factorySeason->consumedCapacityTons());

        $deliveries = DeliveryRecord::query()
            ->with(['tripAssignment.status', 'tripAssignment.supplyRequest'])
            ->whereHas('tripAssignment.status', fn (Builder $query) => $query->where('key', 'delivered'))
            ->whereHas('tripAssignment.supplyRequest', function (Builder $query) use ($factory, $season): void {
                $query->where('factory_id', $factory->id)
                    ->when($season, fn (Builder $seasonQuery) => $seasonQuery
                        ->where('procurement_season_id', $season->id));
            })
            ->get();

        $monthlyDeliveries = $this->monthlyDeliveries($deliveries, $season);
        $payables = DeliveryPayable::query()
            ->with(['costs', 'paymentAllocations.payment.paymentStatus'])
            ->whereHas('deliveryRecord.tripAssignment.supplyRequest', function (Builder $query) use ($factory, $season): void {
                $query->where('factory_id', $factory->id)
                    ->when($season, fn (Builder $seasonQuery) => $seasonQuery
                        ->where('procurement_season_id', $season->id));
            })
            ->get();

        $grossPayable = 0.0;
        $laborCosts = 0.0;
        $transportationCosts = 0.0;
        $netPayable = 0.0;
        $paymentsRecorded = 0.0;
        $outstandingBalance = 0.0;

        foreach ($payables as $payable) {
            $grossPayable += (float) $payable->gross_amount;
            $netPayable += (float) $payable->net_payable;

            foreach ($payable->costs as $cost) {
                if ($cost->cost_type === 'labor') {
                    $laborCosts += (float) $cost->amount;
                } elseif ($cost->cost_type === 'transport') {
                    $transportationCosts += (float) $cost->amount;
                }
            }

            foreach ($payable->paymentAllocations as $allocation) {
                $statusKey = $allocation->payment?->paymentStatus?->key;

                if (in_array($statusKey, self::RELEASED_PAYMENT_STATUSES, true)) {
                    continue;
                }

                if ($statusKey === 'paid') {
                    $paymentsRecorded += (float) $allocation->allocated_amount;
                }
            }

            $reservedAmount = $payable->paymentAllocations
                ->reject(fn ($allocation) => in_array(
                    $allocation->payment?->paymentStatus?->key,
                    self::RELEASED_PAYMENT_STATUSES,
                    true
                ))
                ->sum('allocated_amount');

            $outstandingBalance += max(0, (float) $payable->net_payable - (float) $reservedAmount);
        }

        $capacity = (float) ($season?->total_capacity_tons ?? 0);
        $remainingCapacity = $season
            ? ($season->remainingCapacityTons() ?? 0)
            : 0;

        return [
            'season_label' => $season
                ? ($season->starting_date?->format('Y') ?? 'Season')
                    .'–'
                    .($season->ending_date?->format('Y') ?? 'Season')
                    .' Season'
                : 'All Seasons',
            'request_count' => $requests->count(),
            'statuses' => $statuses,
            'accepted_quantity' => $acceptedQuantity,
            'capacity' => $capacity,
            'remaining_capacity' => $remainingCapacity,
            'deliveries_count' => $deliveries->count(),
            'verified_delivered_quantity' => (float) $deliveries->sum('net_weight_tons'),
            'monthly_deliveries' => $monthlyDeliveries,
            'gross_payable' => $grossPayable,
            'labor_costs' => $laborCosts,
            'transportation_costs' => $transportationCosts,
            'net_payable' => $netPayable,
            'payments_recorded' => $paymentsRecorded,
            'outstanding_balance' => $outstandingBalance,
        ];
    }

    private function monthlyDeliveries(Collection $deliveries, ?ProcurementSeason $season): array
    {
        $start = $season?->starting_date?->copy()->startOfMonth() ?? now()->subMonths(5)->startOfMonth();
        $end = $season?->ending_date?->copy()->startOfMonth() ?? now()->startOfMonth();
        $currentMonth = now()->startOfMonth();

        if ($end->greaterThan($currentMonth)) {
            $end = $currentMonth;
        }

        $months = [];

        if ($end->lt($start)) {
            return [];
        }

        for ($month = $start->copy(); $month->lte($end); $month->addMonth()) {
            $key = $month->format('Y-m');
            $months[$key] = [
                'key' => $key,
                'label' => $month->format('M'),
                'quantity' => 0.0,
            ];
        }

        foreach ($deliveries as $delivery) {
            if (! $delivery->weighed_at) {
                continue;
            }

            $key = $delivery->weighed_at->format('Y-m');

            if (array_key_exists($key, $months)) {
                $months[$key]['quantity'] += (float) $delivery->net_weight_tons;
            }
        }

        return array_values($months);
    }
}
