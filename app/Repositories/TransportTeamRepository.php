<?php

namespace App\Repositories;

use App\Contracts\TransportTeamInterface;

class TransportTeamRepository extends TransportManagementRepository implements TransportTeamInterface
{
    public function __construct()
    {
        parent::__construct('TransportTeam');
    }
}
