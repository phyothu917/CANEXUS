<?php

namespace App\Repositories;

use App\Contracts\TransportTeamAreaInterface;

class TransportTeamAreaRepository extends TransportManagementRepository implements TransportTeamAreaInterface
{
    public function __construct()
    {
        parent::__construct('TransportTeamArea');
    }
}
