<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TransportTeamAreaService;

class TransportTeamAreaController extends Controller
{
    public function __construct(TransportTeamAreaService $service)
    {
        parent::__construct($service);
        $this->bladeFolder = 'TransportTeamArea';
    }
}
