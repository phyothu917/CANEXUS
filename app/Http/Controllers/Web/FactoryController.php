<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryService;

class FactoryController extends Controller
{
    public function __construct(FactoryService $factoryService)
    {
        parent::__construct($factoryService);
    }
}
