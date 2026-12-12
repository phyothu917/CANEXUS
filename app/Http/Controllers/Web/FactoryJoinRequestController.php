<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryJoinRequestService;

class FactoryJoinRequestController extends Controller
{
    public function __construct(
        FactoryJoinRequestService $factoryJoinRequestService
    ) {
        parent::__construct($factoryJoinRequestService);

        $this->bladeFolder = 'factory-join-requests';
    }
}

