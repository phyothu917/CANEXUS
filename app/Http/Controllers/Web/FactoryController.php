<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryService;

class FactoryController extends Controller
{
    protected $factoryService;

    public function __construct(FactoryService $factoryService)
    {
        $this->factoryService = $factoryService;

        parent::__construct($this->factoryService);
    }
}
