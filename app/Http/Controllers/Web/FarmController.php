<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FarmService;

class FarmController extends Controller
{
    protected $farmService;

    public function __construct(FarmService $farmService)
    {
        $this->farmService = $farmService;

        parent::__construct($this->farmService);
    }
}

