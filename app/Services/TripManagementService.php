<?php

namespace App\Services;

use App\Contracts\TripAssignmentInterface;
use App\Models\MasterDataItem;
use App\Models\SupplyRequest;
use App\Models\TripAssignment;
use App\Models\TransportTeam;
use App\Models\TransportTeamMember;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripManagementService extends Common
{
    protected TripAssignmentInterface $tripRepository;

    public function __construct(TripAssignmentInterface $repository)
    {
        $this->tripRepository = $repository;
        parent::__construct($repository);
    }

    public function assignTransportTeams(User $user, array $supplyRequestIds, int $transportTeamId): Collection
    {
        return $this->tripRepository->assignTransportTeams($user, $supplyRequestIds, $transportTeamId);
    }

    public function create(array $data): Model
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return DB::transaction(function () use ($data, $user) {
            $supplyRequest = SupplyRequest::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['supply_request_id']);

            abort_unless(
                $supplyRequest->statusItem?->key === 'accepted',
                409,
                'Only accepted supply requests can be assigned to trips.'
            );

            $team = TransportTeam::query()
                ->whereKey((int) $data['transport_team_id'])
                ->where('factory_id', $supplyRequest->factory_id)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->whereHas('status', fn ($query) => $query->where('key', 'active'))
                ->whereHas('leaderMembership', fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE))
                ->lockForUpdate()
                ->first();

            abort_unless(
                $team && (int) $supplyRequest->transport_team_id === (int) $team->id,
                403,
                'You can only assign trips for supply requests assigned to your active team.'
            );

            $driver = TransportTeamMember::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['driver_team_member_id']);
            $driver->loadMissing('status');
            abort_unless(
                (int) $driver->transport_team_id === (int) $team->id
                    && $driver->status?->key === 'active',
                422,
                'Select an active driver from your transport team.'
            );

            $vehicle = Vehicle::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['vehicle_id']);
            $vehicle->loadMissing('status');
            abort_unless(
                (int) $vehicle->factory_id === (int) $supplyRequest->factory_id
                    && $vehicle->status?->key === 'active',
                422,
                'Select an active vehicle belonging to this factory.'
            );

            $summary = app(SupplyRequestService::class)
                ->quantitySummaryFor($supplyRequest);
            if (! $summary['assignment_eligible']) {
                throw ValidationException::withMessages([
                    'supply_request_id' => $summary['minimum_eligible_vehicle_capacity'] === null
                        ? 'No active eligible factory vehicles are available for this supply request.'
                        : 'Remaining quantity is below the minimum eligible vehicle capacity.',
                ]);
            }

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (
                ! $supplyRequest->transport_start_date
                || ! $supplyRequest->transport_end_date
                || $scheduledAt->toDateString() < $supplyRequest->transport_start_date->toDateString()
                || $scheduledAt->toDateString() > $supplyRequest->transport_end_date->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The scheduled date and time must fall within the factory-defined collection window.',
                ]);
            }

            $plannedQuantity = round((float) $data['planned_tonnage'], 2);
            if ($plannedQuantity > $summary['unassigned_quantity']) {
                throw ValidationException::withMessages([
                    'planned_tonnage' => sprintf(
                        'Planned trip quantity cannot exceed the unassigned quantity of %s tons.',
                        number_format($summary['unassigned_quantity'], 2)
                    ),
                ]);
            }

            if ($plannedQuantity > (float) $vehicle->capacity_tons) {
                throw ValidationException::withMessages([
                    'planned_tonnage' => sprintf(
                        'Planned trip quantity cannot exceed this vehicle capacity of %s tons.',
                        number_format((float) $vehicle->capacity_tons, 2)
                    ),
                ]);
            }

            $conflictingTrip = TripAssignment::query()
                ->where('scheduled_at', $scheduledAt->toDateTimeString())
                ->where(function ($query) use ($driver, $vehicle) {
                    $query->where('driver_team_member_id', $driver->id)
                        ->orWhere('vehicle_id', $vehicle->id);
                })
                ->whereHas('status', fn ($query) => $query
                    ->whereIn('key', ['pending', 'assigned', 'in_transit', 'arrived']))
                ->exists();

            if ($conflictingTrip) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected driver or vehicle already has a trip at this date and time.',
                ]);
            }

            $currentlyInUse = TripAssignment::query()
                ->where(function ($query) use ($driver, $vehicle) {
                    $query->where('driver_team_member_id', $driver->id)
                        ->orWhere('vehicle_id', $vehicle->id);
                })
                ->whereHas('status', fn ($query) => $query
                    ->whereIn('key', ['in_transit', 'arrived']))
                ->exists();

            if ($currentlyInUse) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected driver or vehicle is currently assigned to an active trip.',
                ]);
            }

            return parent::create($data);
        });
    }

    public function getFormData(?Model $model = null): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        $data = $this->tripRepository->tripFormData($user);
        if ($model instanceof TripAssignment) {
            $data['data'] = $model;
        }
        return $data;
    }

    public function getShowData(TripAssignment $trip): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return [
            'statuses' => $this->tripRepository->tripFormData($user)['statuses'],
        ];
    }
}