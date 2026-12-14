<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TripManagementService;

class TripAssignmentController extends Controller
{
    public function __construct(TripManagementService $service)
    {
        parent::__construct($service);
        $this->bladeFolder = 'TripAssignment';
    }
}
