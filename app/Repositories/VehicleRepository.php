<?php

namespace App\Repositories;

use App\Contracts\VehicleInterface;
use App\Models\FactoryMembership;
use App\Models\TripAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VehicleRepository extends TransportManagementRepository implements VehicleInterface
{
    public function __construct()
    {
        parent::__construct('Vehicle');
    }

    public function getIndexData(
        User $user,
        string $serviceName,
        ?string $factoryRelation,
        array $filters
    ): array {
        $scopedQuery = $this->scopedQuery($user, $factoryRelation);
        $activeStatus = fn ($query) => $query->where('key', 'active');
        $inUseTrip = fn ($query) => $query->currentlyInUse();
        $total = (clone $scopedQuery)->count();
        $inUse = (clone $scopedQuery)
            ->whereHas('status', $activeStatus)
            ->whereHas('tripAssignments', $inUseTrip)
            ->count();
        $available = (clone $scopedQuery)
            ->whereHas('status', $activeStatus)
            ->whereDoesntHave('tripAssignments', $inUseTrip)
            ->count();
        $unavailable = max(0, $total - $inUse - $available);
        $percent = static fn (int $count): float => $total === 0
            ? 0
            : round($count / $total * 100, 1);
        $vehicleTypes = (clone $scopedQuery)
            ->select('vehicle_type')
            ->distinct()
            ->orderBy('vehicle_type')
            ->pluck('vehicle_type');
        $query = clone $scopedQuery;
        $search = trim((string) ($filters['search'] ?? ''));
        $type = (string) ($filters['type'] ?? '');
        $availabilityFilter = (string) ($filters['availability'] ?? '');

        if ($search !== '') {
            $query->where('registration_number', 'like', '%' . $search . '%');
        }

        if ($type !== '') {
            $query->where('vehicle_type', $type);
        }

        if ($availabilityFilter === 'available') {
            $query
                ->whereHas('status', $activeStatus)
                ->whereDoesntHave('tripAssignments', $inUseTrip);
        } elseif ($availabilityFilter === 'in_use') {
            $query
                ->whereHas('status', $activeStatus)
                ->whereHas('tripAssignments', $inUseTrip);
        } elseif ($availabilityFilter === 'unavailable') {
            $query->whereDoesntHave('status', $activeStatus);
        } elseif ($availabilityFilter === 'not_available') {
            $query->where(function (Builder $availabilityQuery) use ($activeStatus, $inUseTrip) {
                $availabilityQuery
                    ->whereDoesntHave('status', $activeStatus)
                    ->orWhereHas('tripAssignments', $inUseTrip);
            });
        }

        $direction = ($filters['sort'] ?? null) === 'oldest' ? 'asc' : 'desc';
        $page = max(1, (int) ($filters['page'] ?? 1));

        return [
            'vehicleStats' => [
                'total' => $total,
                'available' => $available,
                'in_use' => $inUse,
                'unavailable' => $unavailable,
                'available_percent' => $percent($available),
                'in_use_percent' => $percent($inUse),
                'unavailable_percent' => $percent($unavailable),
            ],
            'vehicleTypes' => $vehicleTypes,
            'vehicleAvailabilities' => [
                'available' => 'Available',
                'in_use' => 'In Transit',
                'unavailable' => 'Unavailable',
            ],
            $serviceName => $query
                ->with([
                    'factory:id,name',
                    'status',
                    'transportTeamMembers.factoryMembership.user',
                    'transportTeamMembers.status',
                    'tripAssignments' => $inUseTrip,
                ])
                ->orderBy('created_at', $direction)
                ->orderBy('id', $direction)
                ->paginate(10, ['*'], 'page', $page)
                ->withQueryString(),
        ];
    }

    public function getFormData(User $user, ?Model $model, ?int $factoryId): array
    {
        return array_merge(parent::getFormData($user, $model, $factoryId), [
            'activeStatus' => $this->activeStatusItem(),
        ]);
    }

    public function getDetailsData(Vehicle $vehicle, User $user): array
    {
        $vehicle->loadMissing([
            'factory',
            'status',
            'transportTeamMembers.status',
            'transportTeamMembers.factoryMembership.user',
        ]);

        $isDriverVehiclePage = TransportTeamMember::query()
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->whereHas('factoryMembership', fn ($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->exists();
        $driverTeamMember = $isDriverVehiclePage
            ? $vehicle->transportTeamMembers->first(
                fn ($member) => $member->status?->key === 'active'
                    && $member->factoryMembership?->status === FactoryMembership::STATUS_ACTIVE
                    && (int) $member->factoryMembership?->user_id === (int) $user->getKey(),
            )
            : null;
        $assignmentRelations = [
            'supplyRequest:id,request_number',
            'status:id,key,value,label',
            'driverTeamMember.factoryMembership.user:id,first_name,middle_name,last_name,email',
        ];
        $currentAssignmentQuery = TripAssignment::query()
            ->where('vehicle_id', $vehicle->getKey())
            ->whereHas('status', fn ($query) => $query->whereIn('key', ['assigned', 'in_transit', 'arrived']));
        $assignmentHistoryQuery = TripAssignment::query()
            ->where('vehicle_id', $vehicle->getKey());

        if ($isDriverVehiclePage) {
            $driverTeamMemberId = $driverTeamMember?->getKey() ?? 0;
            $currentAssignmentQuery->where('driver_team_member_id', $driverTeamMemberId);
            $assignmentHistoryQuery->where('driver_team_member_id', $driverTeamMemberId);
        }

        if ($this->isTransportLeader($user)) {
            $ledTeamIds = $this->ledTeamIds($user);
            $currentAssignmentQuery->whereIn('transport_team_id', $ledTeamIds);
            $assignmentHistoryQuery->whereIn('transport_team_id', $ledTeamIds);
        }

        $currentAssignment = $currentAssignmentQuery
            ->with($assignmentRelations)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->first();
        $assignmentHistory = $assignmentHistoryQuery
            ->with($assignmentRelations)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
        $activeTeamMember = $vehicle->transportTeamMembers->first(
            fn ($member) => $member->status?->key === 'active'
                && $member->factoryMembership?->status === FactoryMembership::STATUS_ACTIVE
                && (! $isDriverVehiclePage || $member->getKey() === $driverTeamMember?->getKey()),
        );
        $currentDriver = $currentAssignment?->driverTeamMember?->factoryMembership?->user
            ?? $activeTeamMember?->factoryMembership?->user;
        $isCurrentlyInUse = $vehicle->tripAssignments()
            ->currentlyInUse()
            ->exists();
        $availability = $vehicle->status?->key !== 'active'
            ? 'Unavailable'
            : ($isCurrentlyInUse ? 'In Transit' : 'Available');

        return [
            'isDriverVehiclePage' => $isDriverVehiclePage,
            'currentAssignment' => $currentAssignment,
            'assignmentHistory' => $assignmentHistory,
            'activeTeamMember' => $activeTeamMember,
            'currentDriver' => $currentDriver,
            'availability' => $availability,
        ];
    }
}


