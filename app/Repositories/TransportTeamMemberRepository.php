<?php

namespace App\Repositories;

use App\Contracts\TransportTeamMemberInterface;
use App\Models\FactoryMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TransportTeamMemberRepository extends TransportManagementRepository implements TransportTeamMemberInterface
{
    public function __construct()
    {
        parent::__construct('TransportTeamMember');
    }

    public function getIndexData(
        User $user,
        string $serviceName,
        ?string $factoryRelation,
        array $filters
    ): array {
        $data = parent::getIndexData($user, $serviceName, $factoryRelation, $filters);
        $data[$serviceName]->getCollection()->load([
            'factoryMembership.user',
            'transportTeam.leaderMembership.user',
            'status',
            'tripAssignments' => fn ($query) => $query->inTransit(),
        ]);

        return $data;
    }

    public function getVehiclesForDriver(User $user): Collection
    {
        return $this->query()
            ->whereNotNull('vehicle_id')
            ->whereHas('factoryMembership', fn ($query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', FactoryMembership::STATUS_ACTIVE))
            ->whereHas('status', fn ($query) => $query->where('key', 'active'))
            ->with([
                'factoryMembership.factory',
                'transportTeam.factory',
                'vehicle:id,factory_id,registration_number,vehicle_type,capacity_tons,description,status_id,created_at,updated_at',
                'vehicle.factory',
                'vehicle.status',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }
}
