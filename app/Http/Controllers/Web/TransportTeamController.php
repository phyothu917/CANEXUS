<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TransportTeamService;

class TransportTeamController extends Controller
{
    public function __construct(TransportTeamService $service)
    {
        parent::__construct($service);
        $this->bladeFolder = 'TransportTeam';
    }
}
