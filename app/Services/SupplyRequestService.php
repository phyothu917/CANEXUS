<?php

namespace App\Services;

use App\Contracts\SupplyRequestInterface;
use App\Events\SupplyRequestCancelled;
use App\Events\SupplyRequestReviewed;
use App\Events\SupplyRequestSubmitted;
use App\Http\Requests\SupplyRequestIndexRequest;
use App\Models\Factory;
use App\Models\ProcurementSeason;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplyRequestService extends Common
{
    private const ACTIVE_PLANNED_TRIP_STATUSES = [
        'pending',
        'assigned',
        'in_transit',
        'arrived',
    ];

    private const UNAVAILABLE_VEHICLE_TRIP_STATUSES = [
        'in_transit',
        'arrived',
    ];

    private readonly SupplyRequestInterface $supplyRequestRepository;

    public function __construct(
        SupplyRequestInterface $supplyRequestRepository,
        private readonly SupplyRequestEstimateService $estimateService,
        private readonly FarmerNotificationService $farmerNotificationService
    ) {
        $this->supplyRequestRepository = $supplyRequestRepository;
        parent::__construct($supplyRequestRepository);
    }

    public function eligibleTownshipsFor(User $farmer, Factory $factory): Collection
    {
        $this->ensureFarmer($farmer);
        $this->ensureActiveFactory($factory);

        return $this->supplyRequestRepository->getEligibleTownships($factory);
    }

    public function myDeliveriesFor(User $farmer): LengthAwarePaginator
    {
        $this->ensureFarmer($farmer);

        return $this->supplyRequestRepository->getFarmerDeliveryTrips($farmer);
    }

    public function estimateForFactory(
        User $farmer,
        Factory $factory,
        Township $township,
        float $quantity,
        string $harvestDate
    ): array {
        $this->ensureFarmer($farmer);
        $this->ensureActiveFactory($factory);
        $this->ensureMinimumVehicleCapacity($factory, $quantity);
        $this->ensureQuantityWithinSeasonCapacity(
            $this->supplyRequestRepository->getLatestProcurementSeason($factory),
            $quantity
        );

        return $this->estimateService->calculate(
            $factory,
            $township,
            $quantity,
            $harvestDate
        );
    }

    public function submitForFarmer(
        User $farmer,
        Factory $factory,
        array $data
    ): SupplyRequest {
        $this->ensureFarmer($farmer);
        $this->ensureActiveFactory($factory);

        $requestedQuantity = (float) $data['requested_quantity'];
        $this->ensureMinimumVehicleCapacity($factory, $requestedQuantity);

        $season = $this->supplyRequestRepository->getLatestProcurementSeason($factory);

        if (! $season) {
            throw ValidationException::withMessages([
                'factory' => 'This factory has no procurement season available for supply requests.',
            ]);
        }

        $this->ensureQuantityWithinSeasonCapacity($season, $requestedQuantity);

        $township = $this->supplyRequestRepository
            ->findTownshipById((int) $data['township_id']);

        $eligibleTownships = $this->eligibleTownshipsFor($farmer, $factory);
        $estimate = null;

        if ($eligibleTownships->contains('id', $township->id)) {
            $estimate = $this->estimateForFactory(
                $farmer,
                $factory,
                $township,
                $requestedQuantity,
                (string) $data['expected_harvest_date']
            );
        }

        $farm = null;
        $farmLocation = $data['farm_location'] ?? null;

        if (! empty($data['farm_id'])) {
            $farm = $this->supplyRequestRepository
                ->findFarmForFarmer($farmer, (int) $data['farm_id']);

            abort_unless($farm, 404);

            $farmAddress = $farm->addresses->first();
            $farmTownshipId = $farmAddress?->street?->ward?->township?->id
                ?? $farmAddress?->ward?->township?->id
                ?? $farmAddress?->township?->id;

            if ($farmTownshipId !== null && (int) $farmTownshipId !== (int) $township->id) {
                throw ValidationException::withMessages([
                    'farm_id' => 'The selected farm must have a saved address in the selected township.',
                ]);
            }

            $farmLocation = $farmAddress?->address_line ?: $farm->farm_name;
        }

        $paymentDetails = [
            'method_type' => $data['method_type'],
            'provider_name' => $data['provider_name'] ?? null,
            'account_holder_name' => $data['account_holder_name'] ?? null,
            'account_number' => $data['account_number'] ?? null,
            'additional_information' => $data['additional_information'] ?? null,
        ];

        $attributes = array_merge(
            $estimate['snapshot'] ?? [],
            $data,
            [
                'farmer_id' => $farmer->id,
                'factory_id' => $factory->id,
                'procurement_season_id' => $season->id,
                'township_id' => $township->id,
                'farm_id' => $farm?->id,
                'farm_name_snapshot' => $farm?->farm_name,
                'farm_location' => $farmLocation,
                'status_id' => $this->statusId('pending'),
            ]
        );

        unset(
            $attributes['method_type'],
            $attributes['provider_name'],
            $attributes['account_holder_name'],
            $attributes['account_number'],
            $attributes['additional_information']
        );

        $supplyRequest = DB::transaction(function () use (
            $attributes,
            $paymentDetails,
            $season,
            $requestedQuantity
        ) {
            $lockedSeason = ProcurementSeason::query()
                ->lockForUpdate()
                ->findOrFail($season->id);
            $this->ensureQuantityWithinSeasonCapacity($lockedSeason, $requestedQuantity);

            $supplyRequest = $this->supplyRequestRepository
                ->create($attributes);

            $this->supplyRequestRepository
                ->createSupplyRequestPaymentDetail($supplyRequest, $paymentDetails);

            return $supplyRequest;
        });

        event(new SupplyRequestSubmitted($supplyRequest));

        return $supplyRequest;
    }

    public function isSeasonAtCapacity(Factory $factory): bool
    {
        return $this->supplyRequestRepository
            ->getLatestProcurementSeason($factory)
            ?->capacityReached() ?? false;
    }

    public function getIndexData(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $filters = app(SupplyRequestIndexRequest::class)->validated();

        if (! $this->isFactoryReviewer($user)) {
            return [];
        }

        $statuses = $this->supplyRequestStatusItems();

        return array_merge(
            $this->factoryRequestOverview($user, $filters),
            ['requestStatuses' => $statuses]
        );
    }

    public function getShowData(SupplyRequest $supplyRequest): array
    {
        $supplyRequest->loadMissing([
            'tripAssignments.status',
            'tripAssignments.deliveryRecord',
            'tripAssignments.driverTeamMember',
            'tripAssignments.vehicle',
        ]);

        return [
            'transportTeams' => $this->supplyRequestRepository
                ->getEligibleTransportTeamsForSupplyRequest($supplyRequest),
            'quantitySummary' => $this->quantitySummaryFor($supplyRequest),
            'tripHistory' => $supplyRequest->tripAssignments
                ->sortByDesc('scheduled_at')
                ->values(),
        ];
    }

    public function quantitySummariesFor(iterable $supplyRequests): array
    {
        $requests = collect($supplyRequests);
        if ($requests->isEmpty()) {
            return [];
        }

        $requests->each(fn (SupplyRequest $request) => $request->loadMissing([
            'tripAssignments.status',
            'tripAssignments.deliveryRecord',
        ]));

        $minimumCapacities = $this->minimumEligibleVehicleCapacitiesFor(
            $requests->pluck('factory_id')->unique()->values()->all()
        );

        return $requests->mapWithKeys(fn (SupplyRequest $request) => [
            $request->id => $this->quantitySummaryFor(
                $request,
                $minimumCapacities->get((int) $request->factory_id)
            ),
        ])->all();
    }

    public function quantitySummaryFor(
        SupplyRequest $supplyRequest,
        ?float $minimumCapacity = null
    ): array {
        $supplyRequest->loadMissing([
            'tripAssignments.status',
            'tripAssignments.deliveryRecord',
        ]);

        $accepted = (float) ($supplyRequest->accepted_quantity ?? 0);
        $delivered = 0.0;
        $activePlanned = 0.0;
        $hasActiveTrips = false;

        foreach ($supplyRequest->tripAssignments as $trip) {
            $status = $trip->status?->key;

            if ($status === 'delivered' && $trip->deliveryRecord) {
                $delivered += (float) $trip->deliveryRecord->net_weight_tons;
            }

            if (in_array($status, self::ACTIVE_PLANNED_TRIP_STATUSES, true)) {
                $activePlanned += (float) $trip->planned_tonnage;
                $hasActiveTrips = true;
            }
        }

        $cancelled = (float) ($supplyRequest->cancelled_quantity ?? 0);
        $delivered = round($delivered, 2);
        $activePlanned = round($activePlanned, 2);
        $remaining = round(max(0, $accepted - $delivered - $cancelled), 2);
        $unassigned = round(
            max(0, $accepted - $delivered - $activePlanned - $cancelled),
            2
        );
        $minimumCapacity = $minimumCapacity === null
            ? null
            : round($minimumCapacity, 2);
        $minimumCapacity ??= $this->minimumEligibleVehicleCapacitiesFor([
            (int) $supplyRequest->factory_id,
        ])->get((int) $supplyRequest->factory_id);
        $alreadyCancelled = $cancelled > 0 || filled($supplyRequest->cancellation_reason);
        $eligibleStatus = $supplyRequest->statusItem?->key === 'accepted';
        $assignmentEligible = $eligibleStatus
            && $minimumCapacity !== null
            && $unassigned >= $minimumCapacity;
        $cancellationEligible = $eligibleStatus
            && ! $alreadyCancelled
            && ! $hasActiveTrips
            && $unassigned > 0
            && $minimumCapacity !== null
            && $unassigned < $minimumCapacity;

        return [
            'accepted_quantity' => round($accepted, 2),
            'active_planned_quantity' => round($activePlanned, 2),
            'delivered_quantity' => round($delivered, 2),
            'cancelled_quantity' => round($cancelled, 2),
            'remaining_quantity' => round($remaining, 2),
            'unassigned_quantity' => round($unassigned, 2),
            'minimum_eligible_vehicle_capacity' => $minimumCapacity === null
                ? null
                : round($minimumCapacity, 2),
            'assignment_eligible' => $assignmentEligible,
            'cancellation_eligible' => $cancellationEligible,
            'has_active_trips' => $hasActiveTrips,
            'is_resolved' => round($delivered + $cancelled, 2) === round($accepted, 2),
        ];
    }

    public function cancelRemainingForFactory(
        User $reviewer,
        SupplyRequest $supplyRequest,
        string $reason
    ): SupplyRequest {
        $factory = $this->factoryForReviewer($reviewer);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'A cancellation reason is required.',
            ]);
        }

        $cancelledRequest = DB::transaction(function () use (
            $reviewer,
            $factory,
            $supplyRequest,
            $reason
        ) {
            $lockedRequest = $this->supplyRequestRepository
                ->findSupplyRequestForUpdate($supplyRequest->id);
            $this->ensureFactoryOwnsRequest($lockedRequest, $factory);

            abort_unless(
                $lockedRequest->statusItem?->key === 'accepted',
                409,
                'Only accepted supply requests can have remaining quantity cancelled.'
            );
            abort_if(
                $lockedRequest->cancelled_quantity !== null
                    || filled($lockedRequest->cancellation_reason),
                409,
                'The remaining quantity has already been cancelled.'
            );

            $summary = $this->quantitySummaryFor($lockedRequest);
            abort_if(
                $summary['has_active_trips'],
                409,
                'Remaining quantity cannot be cancelled while trips are active.'
            );
            abort_unless(
                $summary['cancellation_eligible'],
                422,
                'The unassigned remaining quantity is not eligible for cancellation.'
            );

            $cancelledAt = now();
            $cancelledQuantity = $summary['unassigned_quantity'];
            $attributes = [
                'cancelled_quantity' => $cancelledQuantity,
                'cancellation_reason' => trim($reason),
                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $reviewer->id,
            ];

            $this->supplyRequestRepository->update($lockedRequest->id, $attributes);

            return $lockedRequest->fresh([
                'farmer',
                'factory',
                'statusItem',
                'cancelledBy',
            ]);
        });

        $this->farmerNotificationService->remainingSupplyCancelled($cancelledRequest);

        return $cancelledRequest;
    }

    public function minimumEligibleVehicleCapacityFor(Factory $factory): ?float
    {
        $ensureActiveFactory = $factory->is_active;
        abort_unless($ensureActiveFactory, 404);

        return $this->minimumEligibleVehicleCapacitiesFor([(int) $factory->id])
            ->get((int) $factory->id);
    }

    private function ensureMinimumVehicleCapacity(Factory $factory, float $quantity): void
    {
        $minimumCapacity = $this->minimumEligibleVehicleCapacityFor($factory);

        if ($minimumCapacity === null) {
            throw ValidationException::withMessages([
                'requested_quantity' => 'This factory has no active eligible vehicle available.',
            ]);
        }

        if ($quantity < $minimumCapacity) {
            throw ValidationException::withMessages([
                'requested_quantity' => sprintf(
                    'Requested quantity must be at least %s tons, the minimum vehicle capacity.',
                    number_format($minimumCapacity, 2)
                ),
            ]);
        }
    }

    private function minimumEligibleVehicleCapacitiesFor(array $factoryIds): \Illuminate\Support\Collection
    {
        if ($factoryIds === []) {
            return collect();
        }

        return Vehicle::query()
            ->whereIn('factory_id', $factoryIds)
            ->where('capacity_tons', '>', 0)
            ->whereHas('factory', fn ($query) => $query->where('is_active', true))
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->whereDoesntHave('tripAssignments', fn ($query) => $query
                ->whereHas('status', fn ($statusQuery) => $statusQuery
                    ->whereIn('key', self::UNAVAILABLE_VEHICLE_TRIP_STATUSES)))
            ->get(['factory_id', 'capacity_tons'])
            ->groupBy('factory_id')
            ->map(fn ($vehicles) => (float) $vehicles->min('capacity_tons'));
    }

    public function cancelForFarmer(User $farmer, SupplyRequest $supplyRequest): void
    {
        $this->ensureFarmer($farmer);

        $cancelledRequest = DB::transaction(function () use ($farmer, $supplyRequest) {
            $lockedRequest = $this->supplyRequestRepository
                ->findSupplyRequestForUpdate($supplyRequest->id);

            abort_unless((int) $lockedRequest->farmer_id === (int) $farmer->id, 403);

            if ((int) $lockedRequest->status_id !== $this->statusId('pending')) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending supply requests can be cancelled.',
                ]);
            }

            $this->supplyRequestRepository->update($lockedRequest->id, [
                'status_id' => $this->statusId('cancelled'),
                'cancelled_at' => now(),
                'cancelled_by' => $farmer->id,
            ]);

            return $lockedRequest->refresh();
        });

        event(new SupplyRequestCancelled($cancelledRequest));
    }

    public function factoryRequestOverview(User $reviewer, array $filters = []): array
    {
        $factory = $this->factoryForReviewer($reviewer);
        $repositoryFilters = $filters;

        if (! empty($filters['status'])) {
            $repositoryFilters['status_id'] = $this->statusId((string) $filters['status']);
        }

        $statusIds = [
            'pending' => $this->statusId('pending'),
            'accepted' => $this->statusId('accepted'),
            'rejected' => $this->statusId('rejected'),
        ];

        return $this->supplyRequestRepository->getFactorySupplyRequestOverview(
            $factory,
            $repositoryFilters,
            $statusIds
        );
    }

    public function acceptForFactory(
        User $reviewer,
        SupplyRequest $supplyRequest,
        float $acceptedQuantity,
        string $transportStartDate,
        string $transportEndDate,
        int $transportTeamId,
        ?string $transportNote = null
    ): void {
        $factory = $this->factoryForReviewer($reviewer);

        abort_if($acceptedQuantity <= 0, 422, 'Accepted quantity must be greater than zero.');

        $transportTeam = $this->supplyRequestRepository
            ->getEligibleTransportTeamForSupplyRequest($transportTeamId, $supplyRequest);

        abort_unless($transportTeam, 422, 'Select an active transport team assigned to this township.');

        $this->reviewPendingRequest($reviewer, $factory, $supplyRequest, [
            'accepted_quantity' => $acceptedQuantity,
            'transport_start_date' => $transportStartDate,
            'transport_end_date' => $transportEndDate,
            'transport_team_id' => $transportTeam->id,
            'transport_assigned_at' => now(),
            'transport_assigned_by' => $reviewer->id,
            'transport_note' => $transportNote,
            'status_id' => $this->statusId('accepted'),
            'rejection_reason' => null,
        ]);

    }

    public function rejectForFactory(
        User $reviewer,
        SupplyRequest $supplyRequest,
        string $reason
    ): void {
        $factory = $this->factoryForReviewer($reviewer);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        $this->reviewPendingRequest($reviewer, $factory, $supplyRequest, [
            'accepted_quantity' => null,
            'transport_start_date' => null,
            'transport_end_date' => null,
            'transport_team_id' => null,
            'transport_assigned_at' => null,
            'transport_assigned_by' => null,
            'transport_note' => null,
            'status_id' => $this->statusId('rejected'),
            'rejection_reason' => $reason,
        ]);
    }

    private function supplyRequestStatusItems(): Collection
    {
        return $this->supplyRequestRepository->getSupplyRequestStatusItems();
    }

    private function statusId(string $key): int
    {
        return (int) $this->supplyRequestRepository
            ->getSupplyRequestStatus($key)
            ->getKey();
    }

    private function isFactoryReviewer(User $user): bool
    {
        return in_array(strtolower($user->role?->name ?? ''), [
            'factory_account',
            'factory_manager',
        ], true);
    }

    private function factoryForReviewer(User $reviewer): Factory
    {
        $roleName = strtolower($reviewer->role?->name ?? '');

        if ($roleName === 'factory_account') {
            $factory = $this->supplyRequestRepository
                ->getActiveFactoryForFactoryAccount($reviewer);
            abort_unless($factory, 403);

            return $factory;
        }

        if ($roleName === 'factory_manager') {
            $membership = $this->supplyRequestRepository
                ->getActiveFactoryMembershipForFactoryManager($reviewer);

            abort_unless($membership?->factory, 403);

            return $membership->factory;
        }

        abort(403, 'You are not authorized to manage factory supply requests.');
    }

    private function ensureActiveFactory(Factory $factory): void
    {
        abort_unless($factory->is_active, 404);
    }

    private function ensureQuantityWithinSeasonCapacity(
        ?ProcurementSeason $season,
        float $requestedQuantity
    ): void
    {
        $remainingCapacity = $season?->remainingCapacityTons();

        if ($remainingCapacity === null) {
            return;
        }

        if ($requestedQuantity > $remainingCapacity) {
            throw ValidationException::withMessages([
                'requested_quantity' => $remainingCapacity > 0
                    ? sprintf(
                        'Only %s tons of seasonal capacity remain. Reduce the requested quantity to continue.',
                        number_format($remainingCapacity, 2)
                    )
                    : 'This factory has reached its seasonal procurement capacity and is no longer accepting supply requests.',
            ]);
        }
    }

    private function ensureFarmer(User $farmer): void
    {
        abort_unless(strtolower($farmer->role?->name ?? '') === 'user', 403);
    }

    private function ensureFactoryOwnsRequest(
        SupplyRequest $supplyRequest,
        Factory $factory
    ): void {
        abort_unless(
            (int) $supplyRequest->factory_id === (int) $factory->id,
            404
        );
    }

    private function reviewPendingRequest(
        User $reviewer,
        Factory $factory,
        SupplyRequest $supplyRequest,
        array $attributes
    ): void {
        DB::transaction(function () use ($reviewer, $factory, $supplyRequest, $attributes) {
            $lockedRequest = $this->supplyRequestRepository
                ->findSupplyRequestForUpdate($supplyRequest->id);

            $this->ensureFactoryOwnsRequest($lockedRequest, $factory);

            abort_unless(
                (int) $lockedRequest->status_id === $this->statusId('pending'),
                409,
                'This request has already been reviewed.'
            );

            if (
                $attributes['status_id'] === $this->statusId('accepted')
                && (float) $attributes['accepted_quantity'] > (float) $lockedRequest->requested_quantity
            ) {
                abort(422, 'Accepted quantity cannot exceed the requested quantity.');
            }

            if ($attributes['status_id'] === $this->statusId('accepted')) {
                $season = ProcurementSeason::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedRequest->procurement_season_id);

                if ($season->total_capacity_tons !== null) {
                    $acceptedRequests = $season->supplyRequests()
                        ->whereHas('statusItem', fn ($query) => $query->where('key', 'accepted'))
                        ->lockForUpdate()
                        ->with(['tripAssignments.status', 'tripAssignments.deliveryRecord'])
                        ->get(['id', 'accepted_quantity', 'procurement_season_id']);
                    $season->setRelation('supplyRequests', $acceptedRequests);
                    $remainingCapacity = $season->remainingCapacityTons();

                    if ($remainingCapacity !== null
                        && (float) $attributes['accepted_quantity'] > $remainingCapacity) {
                        throw ValidationException::withMessages([
                            'accepted_quantity' => sprintf(
                                'Only %s tons remain in this procurement season.',
                                number_format($remainingCapacity, 2)
                            ),
                        ]);
                    }
                }
            }

            $this->supplyRequestRepository->update($lockedRequest->id, array_merge($attributes, [
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]));
            $lockedRequest->refresh();
            event(new SupplyRequestReviewed($lockedRequest));
        });
    }
}
