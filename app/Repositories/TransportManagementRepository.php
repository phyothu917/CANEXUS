<?php

namespace App\Repositories;

use App\Contracts\TransportManagementInterface;
use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\FactoryProcurementArea;
use App\Models\FactoryProcurementDistance;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\TransportTeam;
use App\Models\TransportTeamArea;
use App\Models\TransportTeamMember;
use App\Models\Township;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

abstract class TransportManagementRepository extends BaseRepository implements TransportManagementInterface
{
    public function __construct(string $modelName)
    {
        parent::__construct($modelName);
    }

    public function factoryIdsFor(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        if ($user->can('manage factory directory')) {
            return Factory::query()->pluck('id');
        }

        $roleName = strtolower($user->role?->name ?? '');

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->pluck('factories.id');
        }

        if (in_array($roleName, ['factory_manager', 'transport_leader'], true)) {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn($query) => $query->where('is_active', true))
                ->pluck('factory_id')
                ->unique()
                ->values();
        }

        return collect();
    }

    public function canManageFactory(User $user, int $factoryId): bool
    {
        return $this->factoryIdsFor($user)->contains(
            fn($id) => (int) $id === $factoryId
        );
    }

    public function hasLedTeams(User $user): bool
    {
        return $this->ledTeamIds($user)->isNotEmpty();
    }

    public function isResourceInLedTeam(User $user, Model $resource): bool
    {
        $ledTeamIds = $this->ledTeamIds($user);

        if ($resource instanceof TransportTeam) {
            return $ledTeamIds->contains((int) $resource->getKey());
        }

        if ($resource instanceof TransportTeamArea || $resource instanceof TransportTeamMember) {
            return $ledTeamIds->contains((int) $resource->transport_team_id);
        }

        if ($resource instanceof Vehicle) {
            return $resource->transportTeamMembers()
                ->whereIn('transport_team_id', $ledTeamIds)
                ->exists();
        }

        return false;
    }

    public function canViewResource(User $user, Model $resource): bool
    {
        if ($resource instanceof Vehicle && $this->isDriver($user)) {
            return $this->isVehicleAssignedToDriver($resource, $user);
        }

        if ($this->isTransportLeader($user)) {
            return ! ($resource instanceof TransportTeam)
                && $this->isResourceInLedTeam($user, $resource);
        }

        $factoryId = $this->factoryIdFor($resource);

        return $factoryId !== null && $this->canManageFactory($user, $factoryId);
    }

    public function canViewTeam(User $user, int $teamId): bool
    {
        $team = TransportTeam::query()->find($teamId);

        return $team !== null && $this->canViewResource($user, $team);
    }

    public function getIndexData(
        User $user,
        string $serviceName,
        ?string $factoryRelation,
        array $filters
    ): array {
        $query = $this->scopedQuery($user, $factoryRelation);
        $query = $this->applyIndexSearch($query, (string) ($filters['search'] ?? ''));

        return $this->paginateIndexQuery($query, $serviceName, $filters);
    }

    public function getFormData(User $user, ?Model $model, ?int $factoryId): array
    {
        $factoryIds = $this->factoryIdsFor($user);

        $formData = [
            'factoryIds' => $factoryIds,
            'factories' => Factory::query()
                ->whereIn('id', $factoryIds)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];

        if ($this->model instanceof TransportTeam) {
            $selectedFactoryId = $factoryId
                ?? ($model?->getAttribute('factory_id') ? (int) $model->getAttribute('factory_id') : null)
                ?? $factoryIds->first();

            return array_merge($formData, [
                'factoryId' => $selectedFactoryId,
                'leaders' => FactoryMembership::query()
                    ->with('user')
                    ->where('factory_id', $selectedFactoryId ?? 0)
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->whereHas('user.role', fn($query) => $query->where('name', 'transport_leader'))
                    ->orderBy('id')
                    ->get(),
                'activeStatus' => $this->activeStatusItem(),
            ]);
        }

        if ($this->model instanceof TransportTeamMember) {
            return array_merge($formData, [
                'teams' => TransportTeam::query()
                    ->whereIn('factory_id', $factoryIds)
                    ->orderBy('name')
                    ->get(['id', 'factory_id', 'name']),
                'memberships' => FactoryMembership::query()
                    ->with(['user', 'factory:id,name'])
                    ->whereIn('factory_id', $factoryIds)
                    ->where('status', FactoryMembership::STATUS_ACTIVE)
                    ->orderBy('id')
                    ->get(),
                'activeStatus' => $this->activeStatusItem(),
            ]);
        }

        if ($this->model instanceof TransportTeamArea) {
            $teams = TransportTeam::query()
                ->whereIn('factory_id', $factoryIds)
                ->orderBy('name')
                ->get(['id', 'factory_id', 'name']);
            $distances = FactoryProcurementDistance::query()
                ->with('township:id,name')
                ->whereIn('factory_id', $factoryIds)
                ->where('is_active', true)
                ->get()
                ->filter(fn($distance) => $distance->township !== null);
            $procurementRegionIds = FactoryProcurementArea::query()
                ->whereIn('factory_id', $factoryIds)
                ->where('is_active', true)
                ->pluck('region_id');
            $areaTownships = Township::query()
                ->whereHas('district', fn($query) => $query
                    ->whereIn('region_id', $procurementRegionIds))
                ->orderBy('name')
                ->get(['id', 'name']);
            $availableTownships = $distances
                ->pluck('township')
                ->merge($areaTownships)
                ->filter()
                ->unique('id')
                ->sortBy('name');
            $statusData = $model
                ? [
                    'statuses' => MasterDataCategory::query()
                        ->where('key', 'status')
                        ->firstOrFail()
                        ->items()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get(),
                ]
                : ['activeStatus' => $this->activeStatusItem()];

            return array_merge($formData, $statusData, [
                'teams' => $teams,
                'townships' => $availableTownships,
            ]);
        }

        return $formData;
    }

    protected function scopedQuery(User $user, ?string $factoryRelation): Builder
    {
        $query = $this->query();
        $factoryIds = $this->factoryIdsFor($user);

        if ($this->isTransportLeader($user)) {
            $ledTeamIds = $this->ledTeamIds($user);
            $model = $this->getModelInstance();

            if ($model instanceof TransportTeam) {
                $query->whereIn('id', $ledTeamIds);
            } elseif ($model instanceof TransportTeamArea || $model instanceof TransportTeamMember) {
                $query->whereIn('transport_team_id', $ledTeamIds);
            } elseif ($model instanceof Vehicle) {
                $query->whereIn('factory_id', $factoryIds);
            }
        }

        if ($factoryRelation !== null) {
            $query->whereHas(
                $factoryRelation,
                fn($relatedQuery) => $relatedQuery->whereIn('factory_id', $factoryIds)
            );
        } else {
            $query->whereIn('factory_id', $factoryIds);
        }

        return $query;
    }

    protected function activeStatusItem(string $key = 'active'): MasterDataItem
    {
        return MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail()
            ->items()
            ->where('key', $key)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function paginateIndexQuery(Builder $query, string $serviceName, array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));

        return [
            $serviceName => $query
                ->orderByDesc('created_at')
                ->orderByDesc($this->model->getKeyName())
                ->paginate(10, ['*'], 'page', $page)
                ->withQueryString(),
        ];
    }

    protected function applyIndexSearch(Builder $query, string $search): Builder
    {
        $isTeamQuery = $this->model instanceof TransportTeam;
        $isDriverQuery = $this->model instanceof TransportTeamMember;
        $isAreaQuery = $this->model instanceof TransportTeamArea;

        if ((! $isTeamQuery && ! $isDriverQuery && ! $isAreaQuery) || trim($search) === '') {
            return $query;
        }

        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            $query->where(function (Builder $searchQuery) use ($isTeamQuery, $isDriverQuery, $isAreaQuery, $like) {
                if ($isTeamQuery) {
                    $searchQuery
                        ->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('factory', fn($factoryQuery) => $factoryQuery
                            ->where('name', 'like', $like))
                        ->orWhereHas('leaderMembership.user', fn($userQuery) => $userQuery
                            ->where('first_name', 'like', $like)
                            ->orWhere('middle_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('email', 'like', $like));
                } elseif ($isDriverQuery) {
                    $searchQuery
                        ->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhereHas('factoryMembership.user', fn($driverQuery) => $driverQuery
                            ->where('first_name', 'like', $like)
                            ->orWhere('middle_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('email', 'like', $like))
                        ->orWhereHas('transportTeam', fn($teamQuery) => $teamQuery
                            ->where('name', 'like', $like))
                        ->orWhereHas('vehicle', fn($vehicleQuery) => $vehicleQuery
                            ->where('registration_number', 'like', $like));
                } elseif ($isAreaQuery) {
                    $searchQuery
                        ->where('notes', 'like', $like)
                        ->orWhereHas('transportTeam', fn($teamQuery) => $teamQuery
                            ->where('name', 'like', $like))
                        ->orWhereHas('township', fn($townshipQuery) => $townshipQuery
                            ->where('name', 'like', $like)
                            ->orWhere('name_local', 'like', $like))
                        ->orWhereHas('status', fn($statusQuery) => $statusQuery
                            ->where('key', 'like', $like)
                            ->orWhere('value', 'like', $like)
                            ->orWhere('label', 'like', $like));
                }
            });
        }

        return $query;
    }

    protected function isTransportLeader(User $user): bool
    {
        return strtolower($user->role?->name ?? '') === 'transport_leader';
    }

    private function isDriver(User $user): bool
    {
        return TransportTeamMember::query()
            ->whereHas('status', fn($query) => $query->where('key', 'active'))
            ->whereHas('factoryMembership', fn($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->exists();
    }

    private function isVehicleAssignedToDriver(Vehicle $vehicle, User $user): bool
    {
        return $vehicle->transportTeamMembers()
            ->whereHas('status', fn($query) => $query->where('key', 'active'))
            ->whereHas('factoryMembership', fn($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->exists();
    }

    protected function ledTeamIds(User $user): Collection
    {
        return TransportTeam::query()
            ->whereHas('leaderMembership', fn($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->whereHas('factory', fn($query) => $query->where('is_active', true))
            ->pluck('id');
    }

    private function factoryIdFor(Model $resource): ?int
    {
        $factoryId = match (true) {
            $resource instanceof TransportTeam,
            $resource instanceof Vehicle => $resource->factory_id,
            $resource instanceof TransportTeamArea,
            $resource instanceof TransportTeamMember => $resource->transportTeam?->factory_id,
            default => null,
        };

        return $factoryId === null ? null : (int) $factoryId;
    }
}
