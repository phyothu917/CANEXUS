<?php

namespace App\Services;

use App\Contracts\TransportTeamAreaInterface;

class TransportTeamAreaService extends TransportManagementService
{
    public function __construct(TransportTeamAreaInterface $repository)
    {
        parent::__construct($repository, 'transportTeam');
    }
}
