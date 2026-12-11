<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryProcurementAreaService;

class FactoryProcurementAreaController extends Controller
{
    public function __construct(FactoryProcurementAreaService $areaService)
    {
        parent::__construct($areaService);
        $this->bladeFolder = 'FactoryProcurementArea';
    }
}
