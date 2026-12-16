<?php

namespace App\Services;

use App\Contracts\SupplyRequestInterface;
use App\Events\SupplyRequestCancelled;
use App\Events\SupplyRequestSubmitted;
use App\Events\SupplyRequestReviewed;
use App\Models\Factory;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\SupplyRequestIndexRequest;

class SupplyRequestService extends Common
{
    private readonly SupplyRequestInterface $supplyRequestRepository;

    public function __construct(
        SupplyRequestInterface $supplyRequestRepository,
        private readonly SupplyRequestEstimateService $estimateService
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

        $township = $this->supplyRequestRepository
            ->findTownshipById((int) $data['township_id']);

        $eligibleTownships = $this->eligibleTownshipsFor($farmer, $factory);
        $estimate = null;

        if ($eligibleTownships->contains('id', $township->id)) {
            try {
                $estimate = $this->estimateForFactory(
                    $farmer,
                    $factory,
                    $township,
                    (float) $data['requested_quantity'],
                    (string) $data['expected_harvest_date']
                );
            } catch (ValidationException $exception) {
                $distanceErrors = $exception->errors()['township_id'] ?? [];

                if (! in_array(SupplyRequestEstimateService::MISSING_DISTANCE_MESSAGE, $distanceErrors, true)) {
                    throw $exception;
                }
            }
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

        $season = $this->supplyRequestRepository->getLatestProcurementSeason($factory);

        if (! $season) {
            throw ValidationException::withMessages([
                'factory' => 'This factory has no procurement season available for supply requests.',
            ]);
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

        $supplyRequest = DB::transaction(function () use ($attributes, $paymentDetails) {
            $supplyRequest = $this->supplyRequestRepository
                ->create($attributes);

            $this->supplyRequestRepository
                ->createSupplyRequestPaymentDetail($supplyRequest, $paymentDetails);

            return $supplyRequest;
        });

        event(new SupplyRequestSubmitted($supplyRequest));

        return $supplyRequest;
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
        return [
            'transportTeams' => $this->supplyRequestRepository
                ->getActiveTransportTeamsForFactory((int) $supplyRequest->factory_id),
        ];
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
        string $transportScheduledAt,
        int $transportTeamId,
        ?string $transportNote = null
    ): void {
        $factory = $this->factoryForReviewer($reviewer);

        abort_if($acceptedQuantity <= 0, 422, 'Accepted quantity must be greater than zero.');

        $transportTeam = $this->supplyRequestRepository
            ->getActiveTransportTeamForFactory($transportTeamId, $factory->id);

        abort_unless($transportTeam, 422, 'Select an active transport team from this factory.');

        $this->reviewPendingRequest($reviewer, $factory, $supplyRequest, [
            'accepted_quantity' => $acceptedQuantity,
            'transport_scheduled_at' => $transportScheduledAt,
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
            'transport_scheduled_at' => null,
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

            $this->supplyRequestRepository->update($lockedRequest->id, array_merge($attributes, [
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]));
            $lockedRequest->refresh();
            event(new SupplyRequestReviewed($lockedRequest));
        });
    }
}
