<?php

namespace App\Policies;

use App\Contracts\TransportTeamInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class TransportManagementPolicy
{
    public function viewAny(User $user): bool
    {
        if (\App\Services\TransportManagementService::isTransportLeader($user)) {
            return $this->repository()->hasLedTeams($user);
        }

        return $this->repository()->factoryIdsFor($user)->isNotEmpty();
    }

    public function view(User $user, Model $resource): bool
    {
        return $this->repository()->canViewResource($user, $resource);
    }

    public function create(User $user): bool
    {
        return ! \App\Services\TransportManagementService::isTransportLeader($user)
            && $this->viewAny($user);
    }

    public function manageFactory(User $user, int $factoryId): bool
    {
        return $this->repository()->canManageFactory($user, $factoryId);
    }

    public function manageTeam(User $user, int $teamId): bool
    {
        return $this->repository()->canViewTeam($user, $teamId);
    }

    public function update(User $user, Model $resource): bool
    {
        return ! \App\Services\TransportManagementService::isTransportLeader($user)
            && $this->view($user, $resource);
    }

    public function delete(User $user, Model $resource): bool
    {
        return ! \App\Services\TransportManagementService::isTransportLeader($user)
            && $this->view($user, $resource);
    }

    protected function repository(): TransportTeamInterface
    {
        return app(TransportTeamInterface::class);
    }
}
