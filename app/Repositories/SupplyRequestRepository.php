<?php

namespace App\Repositories;

use App\Contracts\SupplyRequestInterface;
use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\Farm;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\ProcurementSeason;
use App\Models\SupplyRequest;
use App\Models\SupplyRequestPaymentDetail;
use App\Models\Township;
use App\Models\TripAssignment;
use App\Models\TransportTeam;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;

class SupplyRequestRepository extends BaseRepository implements SupplyRequestInterface
{
    public function __construct()
    {
        parent::__construct('SupplyRequest');
    }

    public function getActiveTransportTeamsForFactory(int $factoryId): Collection
    {
        return TransportTeam::query()
            ->where('factory_id', $factoryId)
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->orderBy('name')
            ->get(['id', 'factory_id', 'name']);
    }

    public function getActiveTransportTeamForFactory(int $transportTeamId, int $factoryId): ?TransportTeam
    {
        return TransportTeam::query()
            ->whereKey($transportTeamId)
            ->where('factory_id', $factoryId)
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->first();
    }

    public function getEligibleTransportTeamsForSupplyRequest(SupplyRequest $supplyRequest): Collection
    {
        return $this->eligibleTransportTeamsForSupplyRequestQuery($supplyRequest)
            ->orderBy('name')
            ->get(['id', 'factory_id', 'name']);
    }

    public function getEligibleTransportTeamForSupplyRequest(
        int $transportTeamId,
        SupplyRequest $supplyRequest
    ): ?TransportTeam {
        return $this->eligibleTransportTeamsForSupplyRequestQuery($supplyRequest)
            ->whereKey($transportTeamId)
            ->first();
    }

    private function eligibleTransportTeamsForSupplyRequestQuery(SupplyRequest $supplyRequest): Builder
    {
        return TransportTeam::query()
            ->where('factory_id', $supplyRequest->factory_id)
            ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
            ->whereHas('areas', fn (Builder $query) => $query
                ->where('township_id', $supplyRequest->township_id)
                ->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'active')));
    }

    public function getEligibleTownships(Factory $factory): Collection
    {
        $regionIds = $factory->procurementAreas()
            ->where('is_active', true)
            ->pluck('region_id');

        return Township::query()
            ->whereHas('district', fn ($query) => $query->whereIn('region_id', $regionIds))
            ->orderBy('name')
            ->get(['id', 'name', 'name_local']);
    }

    public function getFarmerDeliveryTrips(User $farmer): LengthAwarePaginator
    {
        return TripAssignment::query()
            ->whereHas('supplyRequest', fn (Builder $query) => $query
                ->where('farmer_id', $farmer->id))
            ->with([
                'supplyRequest.factory',
                'supplyRequest.township',
                'transportTeam',
                'driverTeamMember.factoryMembership.user',
                'vehicle',
                'status',
                'deliveryRecord',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function getSupplyRequestStatusItems(): Collection
    {
        return MasterDataCategory::query()
            ->where('key', 'supply-request-status')
            ->firstOrFail()
            ->items()
            ->orderBy('sort_order')
            ->get();
    }

    public function getSupplyRequestStatus(string $key): MasterDataItem
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'supply-request-status'))
            ->where('key', $key)
            ->firstOrFail();
    }

    public function getActiveFactoryForFactoryAccount(User $user): ?Factory
    {
        return $user->factory()
            ->where('is_active', true)
            ->first();
    }

    public function getActiveFactoryMembershipForFactoryManager(User $user): ?FactoryMembership
    {
        return $user->factoryMemberships()
            ->where('status', FactoryMembership::STATUS_ACTIVE)
            ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
            ->with('factory')
            ->first();
    }

    public function findSupplyRequestForUpdate(int $supplyRequestId): SupplyRequest
    {
        return SupplyRequest::query()
            ->lockForUpdate()
            ->findOrFail($supplyRequestId);
    }

    public function getFactorySupplyRequestOverview(
        Factory $factory,
        array $filters,
        array $statusIds
    ): array {
        $factoryRequests = SupplyRequest::query()->where('factory_id', $factory->id);
        $filteredRequests = clone $factoryRequests;

        if ($statusId = $filters['status_id'] ?? null) {
            $filteredRequests->where('status_id', $statusId);
        }

        if ($regionId = $filters['region_id'] ?? null) {
            $filteredRequests->whereHas(
                'township.district',
                fn (Builder $query) => $query->where('region_id', $regionId)
            );
        }

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $term = '%' . $search . '%';

            $filteredRequests->where(function (Builder $query) use ($search, $term) {
                $query->where('request_number', 'like', $term)
                    ->orWhereHas('farmer', function (Builder $farmerQuery) use ($search) {
                        foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $part) {
                            $partTerm = '%' . $part . '%';

                            $farmerQuery->where(function (Builder $nameQuery) use ($partTerm) {
                                $nameQuery->where('first_name', 'like', $partTerm)
                                    ->orWhere('middle_name', 'like', $partTerm)
                                    ->orWhere('last_name', 'like', $partTerm);
                            });
                        }
                    });

                if (ctype_digit($search)) {
                    $query->orWhere('farmer_id', (int) $search);
                }
            });
        }

        $submitted = $filters['submitted'] ?? null;

        if ($submitted === 'today') {
            $filteredRequests->whereDate('created_at', today());
        } elseif ($days = match ($submitted) {
            '7_days' => 7,
            '30_days' => 30,
            '90_days' => 90,
            default => null,
        }) {
            $filteredRequests->where('created_at', '>=', now()->subDays($days)->startOfDay());
        }

        $procurementAreas = $this->getProcurementAreasForFactory($factory);
        $transportTeams = $this->getActiveTransportTeamsForFactory($factory->id);

        return [
            'factory' => $factory,
            'totalCount' => (clone $factoryRequests)->count(),
            'pendingCount' => (clone $factoryRequests)
                ->where('status_id', $statusIds['pending'])
                ->count(),
            'acceptedCount' => (clone $factoryRequests)
                ->where('status_id', $statusIds['accepted'])
                ->count(),
            'rejectedCount' => (clone $factoryRequests)
                ->where('status_id', $statusIds['rejected'])
                ->count(),
            'procurementAreas' => $procurementAreas,
            'transportTeams' => $transportTeams,
            'filters' => $filters,
            'supplyRequests' => $filteredRequests
                ->with(['farmer.media', 'township', 'statusItem'])
                ->latest('created_at')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ];
    }

    public function getProcurementAreasForFactory(Factory $factory): SupportCollection
    {
        return $factory->procurementAreas()
            ->where('is_active', true)
            ->with('region')
            ->get()
            ->pluck('region')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    public function findTownshipById(int $townshipId): Township
    {
        return Township::query()->findOrFail($townshipId);
    }

    public function findFarmForFarmer(User $farmer, int $farmId): ?Farm
    {
        return $farmer->farms()
            ->with([
                'addresses.township',
                'addresses.ward.township',
                'addresses.street.ward.township',
            ])
            ->find($farmId);
    }

    public function getLatestProcurementSeason(Factory $factory): ?ProcurementSeason
    {
        return $factory->procurementSeasons()
            ->orderByDesc('starting_date')
            ->orderByDesc('id')
            ->first();
    }

    public function createSupplyRequestPaymentDetail(
        SupplyRequest $supplyRequest,
        array $attributes
    ): SupplyRequestPaymentDetail {
        return $supplyRequest->paymentDetails()->create($attributes);
    }
}
