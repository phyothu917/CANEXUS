<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\VehicleService;

class VehicleController extends Controller
{
    public function __construct(VehicleService $service)
    {
        parent::__construct($service);
        $this->bladeFolder = 'Vehicle';
    }
}
