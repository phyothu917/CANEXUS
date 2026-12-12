<?php

namespace App\Services;

use App\Contracts\TransportTeamInterface;

class TransportTeamService extends TransportManagementService
{
    public function __construct(TransportTeamInterface $repository)
    {
        parent::__construct($repository);
    }
}
