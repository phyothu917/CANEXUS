<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface TransportManagementInterface extends BaseInterface
{
    public function factoryIdsFor(?User $user): Collection;

    public function canManageFactory(User $user, int $factoryId): bool;

    public function hasLedTeams(User $user): bool;

    public function isResourceInLedTeam(User $user, Model $resource): bool;

    public function canViewResource(User $user, Model $resource): bool;

    public function canViewTeam(User $user, int $teamId): bool;

    public function getIndexData(
        User $user,
        string $serviceName,
        ?string $factoryRelation,
        array $filters
    ): array;

    public function getFormData(User $user, ?Model $model, ?int $factoryId): array;
}
