<?php

namespace App\Services;

use App\Contracts\TransportTeamMemberInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TransportTeamMemberService extends TransportManagementService
{
    private TransportTeamMemberInterface $memberRepository;

    public function __construct(TransportTeamMemberInterface $repository)
    {
        $this->memberRepository = $repository;
        parent::__construct($repository, 'transportTeam');
    }

    public function getVehiclesForDriver(User $user): Collection
    {
        return $this->memberRepository->getVehiclesForDriver($user);
    }
}
