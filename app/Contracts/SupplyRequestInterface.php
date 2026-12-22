<?php

namespace App\Contracts;

use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\Farm;
use App\Models\ProcurementSeason;
use App\Models\SupplyRequest;
use App\Models\SupplyRequestPaymentDetail;
use App\Models\Township;
use App\Models\TransportTeam;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;

interface SupplyRequestInterface extends BaseInterface
{
    public function getActiveTransportTeamsForFactory(int $factoryId): Collection;

    public function getActiveTransportTeamForFactory(int $transportTeamId, int $factoryId): ?TransportTeam;

    public function getEligibleTransportTeamsForSupplyRequest(SupplyRequest $supplyRequest): Collection;

    public function getEligibleTransportTeamForSupplyRequest(
        int $transportTeamId,
        SupplyRequest $supplyRequest
    ): ?TransportTeam;

    public function getEligibleTownships(Factory $factory): Collection;

    public function getFarmerDeliveryTrips(User $farmer): LengthAwarePaginator;

    public function getSupplyRequestStatusItems(): Collection;

    public function getSupplyRequestStatus(string $key): Model;

    public function getActiveFactoryForFactoryAccount(User $user): ?Factory;

    public function getActiveFactoryMembershipForFactoryManager(User $user): ?FactoryMembership;

    public function findSupplyRequestForUpdate(int $supplyRequestId): SupplyRequest;

    public function getFactorySupplyRequestOverview(
        Factory $factory,
        array $filters,
        array $statusIds
    ): array;

    public function getProcurementAreasForFactory(Factory $factory): SupportCollection;

    public function findTownshipById(int $townshipId): Township;

    public function findFarmForFarmer(User $farmer, int $farmId): ?Farm;

    public function getLatestProcurementSeason(Factory $factory): ?ProcurementSeason;



    public function createSupplyRequestPaymentDetail(
        SupplyRequest $supplyRequest,
        array $attributes
    ): SupplyRequestPaymentDetail;
}
