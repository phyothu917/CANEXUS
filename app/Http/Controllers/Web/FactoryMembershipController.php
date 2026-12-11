<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryMembershipService;

class FactoryMembershipController extends Controller
{
    public function __construct(FactoryMembershipService $factoryMembershipService)
    {
        parent::__construct($factoryMembershipService);

        $this->bladeFolder = 'factory-memberships';
    }
}
