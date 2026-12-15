<?php

namespace App\Repositories;

use App\Contracts\TripAssignmentInterface;
use App\Models\FactoryMembership;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\SupplyRequest;
use App\Models\TransportTeam;
use App\Models\TransportTeamMember;
use App\Models\TripAssignment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TripAssignmentRepository extends BaseRepository implements TripAssignmentInterface
{
    public function __construct()
    {
        parent::__construct('TripAssignment');
    }

    public function assignTransportTeams(User $user, array $supplyRequestIds, int $transportTeamId): Collection
    {
        $ids = collect($supplyRequestIds)->map(fn ($id) => (int) $id)->unique()->values();
        abort_if($ids->isEmpty(), 422, 'Select at least one supply request.');

        $assigned = collect();
        DB::transaction(function () use ($user, $ids, $transportTeamId, &$assigned) {
            foreach ($ids as $id) {
                $locked = SupplyRequest::query()
                    ->with('statusItem')
                    ->lockForUpdate()
                    ->findOrFail($id);

                abort_unless($locked->statusItem?->key === 'accepted', 409, 'Only accepted supply requests can be assigned to a transport team.');
                abort_unless($this->canManageFactoryRequest($user, $locked), 403);

                $team = TransportTeam::query()
                    ->whereKey($transportTeamId)
                    ->where('factory_id', $locked->factory_id)
                    ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
                    ->first();

                abort_unless($team, 422, 'The transport team does not belong to this factory or is inactive.');

                $locked->update([
                    'transport_team_id' => $team->id,
                    'transport_assigned_at' => now(),
                    'transport_assigned_by' => $user->id,
                ]);

                $assigned->push($locked->fresh(['transportTeam', 'statusItem']));
            }
        });

        return $assigned;
    }

    public function scopedTrips(User $user): Builder
    {
        $query = $this->query()->with([
            'supplyRequest',
            'transportTeam',
            'driverTeamMember.factoryMembership.user',
            'vehicle',
            'status',
        ]);

        $roleName = $this->activeRoleName($user);
        if ($roleName === 'transport_leader') {
            $teamIds = $this->ledTeamIds($user);
            return $query->whereHas(
                'transportTeam',
                fn (Builder $teamQuery) => $teamQuery->whereKey($teamIds)
            );
        }

        $factoryIds = $this->factoryIdsFor($user);
        return $query->whereHas('supplyRequest', fn (Builder $query) =>
            $query->whereIn('factory_id', $factoryIds)
        );
    }

    public function tripFormData(User $user): array
    {
        $roleName = $this->activeRoleName($user);
        $factoryIds = $this->factoryIdsFor($user);

        $teamQuery = TransportTeam::query()
            ->whereIn('factory_id', $factoryIds)
            ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
            ->orderBy('name');

        if ($roleName === 'transport_leader') {
            $teamQuery->whereIn('id', $this->ledTeamIds($user));
        }

        $teams = $teamQuery->get(['id', 'factory_id', 'name']);
        $teamIds = $teams->pluck('id');
        $acceptedRequests = SupplyRequest::query()
            ->with(['farmer', 'township', 'transportTeam', 'tripAssignments'])
            ->whereIn('factory_id', $factoryIds)
            ->whereIn('transport_team_id', $teamIds)
            ->whereHas('statusItem', fn (Builder $query) => $query->where('key', 'accepted'))
            ->orderByDesc('id')
            ->get()
            ->filter(fn (SupplyRequest $request) =>
                (float) $request->tripAssignments->sum('planned_tonnage')
                    < (float) $request->accepted_quantity
            )
            ->values();

        $drivers = TransportTeamMember::query()
            ->with(['factoryMembership.user', 'vehicle', 'transportTeam'])
            ->whereIn('transport_team_id', $teamIds)
            ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
            ->whereDoesntHave('tripAssignments', fn (Builder $query) => $query
                ->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                    ->whereIn('key', ['in_transit', 'arrived'])))
            ->get();

        $vehicles = Vehicle::query()
            ->with('factory:id,name')
            ->whereIn('factory_id', $factoryIds)
            ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
            ->whereDoesntHave('tripAssignments', fn (Builder $query) => $query
                ->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                    ->whereIn('key', ['in_transit', 'arrived'])))
            ->orderBy('registration_number')
            ->get(['id', 'factory_id', 'registration_number', 'capacity_tons']);

        $statuses = $this->tripStatuses();

        return compact('teams', 'acceptedRequests', 'drivers', 'vehicles', 'statuses');
    }

    private function tripStatuses(): Collection
    {
        return MasterDataCategory::query()
            ->where('key', 'trip-status')
            ->firstOrFail()
            ->items()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    private function factoryIdsFor(User $user): Collection
    {
        $roleName = $this->activeRoleName($user);
        if ($roleName === 'factory_account') {
            return $user->factory()->where('is_active', true)->pluck('factories.id');
        }
        if (in_array($roleName, ['factory_manager', 'transport_leader', 'warehouse'], true)) {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
                ->pluck('factory_id')
                ->unique()
                ->values();
        }
        if ($user->can('manage factory directory')) {
            return \App\Models\Factory::query()->pluck('id');
        }
        return collect();
    }

    private function ledTeamIds(User $user): Collection
    {
        return TransportTeam::query()
            ->whereHas('leaderMembership', fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('status', fn (Builder $query) => $query->where('key', 'active'))
            ->pluck('id');
    }

    private function activeRoleName(User $user): string
    {
        $activeRole = request()->attributes->get('activeRole');

        return strtolower(
            $activeRole?->name
            ?? $user->role?->name
            ?? ''
        );
    }

    protected function applyRoleScope(Builder $query): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $query->whereRaw('1 = 0');
            return;
        }

        $roleName = $this->activeRoleName($user);

        if ($roleName === 'transport_leader') {
            $teamIds = $this->ledTeamIds($user);
            $query->whereHas(
                'transportTeam',
                fn (Builder $teamQuery) => $teamQuery->whereKey($teamIds)
            );
            return;
        }

        if (in_array($roleName, ['factory_account', 'factory_manager', 'warehouse'], true)) {
            $factoryIds = $this->factoryIdsFor($user);
            $query->whereHas(
                'supplyRequest',
                fn (Builder $requestQuery) => $requestQuery->whereIn('factory_id', $factoryIds)
            );
            return;
        }

        if (! $user->can('manage factory directory')) {
            $query->whereRaw('1 = 0');
        }
    }

    protected function applyAllByRoleSearch(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        $like = '%' . $search . '%';

        return $query->where(function (Builder $searchQuery) use ($like) {
            $searchQuery
                ->where('trip_number', 'like', $like)
                ->orWhereHas(
                    'supplyRequest',
                    fn (Builder $requestQuery) => $requestQuery->where('request_number', 'like', $like)
                )
                ->orWhereHas(
                    'transportTeam',
                    fn (Builder $teamQuery) => $teamQuery->where('name', 'like', $like)
                )
                ->orWhereHas(
                    'vehicle',
                    fn (Builder $vehicleQuery) => $vehicleQuery->where('registration_number', 'like', $like)
                )
                ->orWhereHas(
                    'driverTeamMember',
                    fn (Builder $driverQuery) => $driverQuery
                        ->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                )
                ->orWhereHas(
                    'driverTeamMember.factoryMembership.user',
                    fn (Builder $driverQuery) => $driverQuery
                        ->where('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                );
        });
    }

    private function canManageFactoryRequest(User $user, SupplyRequest $request): bool
    {
        $roleName = strtolower($user->role?->name ?? '');
        if ($roleName === 'factory_account') {
            return $user->factory()->whereKey($request->factory_id)->where('is_active', true)->exists();
        }
        if ($roleName === 'factory_manager') {
            return $user->factoryMemberships()
                ->where('factory_id', $request->factory_id)
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->exists();
        }
        return $user->can('manage factory directory');
    }

}