<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryCanePriceService;

class FactoryCanePriceController extends Controller
{
    public function __construct(FactoryCanePriceService $canePriceService)
    {
        parent::__construct($canePriceService);
        $this->bladeFolder = 'FactoryCanePrice';
    }
}
