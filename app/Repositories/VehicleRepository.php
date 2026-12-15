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
        $activeTeamMember = fn ($query) => $query->whereHas('status', $activeStatus);
        $total = (clone $scopedQuery)->count();
        $assigned = (clone $scopedQuery)
            ->whereHas('status', $activeStatus)
            ->whereHas('transportTeamMembers', $activeTeamMember)
            ->count();
        $available = (clone $scopedQuery)
            ->whereHas('status', $activeStatus)
            ->whereDoesntHave('transportTeamMembers', $activeTeamMember)
            ->count();
        $unavailable = max(0, $total - $assigned - $available);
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
                ->whereDoesntHave('transportTeamMembers', $activeTeamMember);
        } elseif ($availabilityFilter === 'not_available') {
            $query->where(function (Builder $availabilityQuery) use ($activeStatus, $activeTeamMember) {
                $availabilityQuery
                    ->whereDoesntHave('status', $activeStatus)
                    ->orWhereHas('transportTeamMembers', $activeTeamMember);
            });
        }

        $direction = ($filters['sort'] ?? null) === 'oldest' ? 'asc' : 'desc';
        $page = max(1, (int) ($filters['page'] ?? 1));

        return [
            'vehicleStats' => [
                'total' => $total,
                'available' => $available,
                'assigned' => $assigned,
                'unavailable' => $unavailable,
                'available_percent' => $percent($available),
                'assigned_percent' => $percent($assigned),
                'unavailable_percent' => $percent($unavailable),
            ],
            'vehicleTypes' => $vehicleTypes,
            'vehicleAvailabilities' => [
                'available' => 'Available',
                'not_available' => 'Not Available',
            ],
            $serviceName => $query
                ->with([
                    'factory:id,name',
                    'status',
                    'transportTeamMembers.factoryMembership.user',
                    'transportTeamMembers.status',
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

        $isDriverVehiclePage = strtolower($user->role?->name ?? '') === 'driver';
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
                && (! $isDriverVehiclePage || $member->getKey() === $driverTeamMember?->getKey()),
        );
        $currentDriver = $currentAssignment?->driverTeamMember?->factoryMembership?->user
            ?? $activeTeamMember?->factoryMembership?->user;
        $availability = $vehicle->status?->key === 'active'
            && ! $currentAssignment
            && ! $activeTeamMember
                ? 'Available'
                : 'Not Available';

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


