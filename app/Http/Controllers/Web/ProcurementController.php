<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ProcurementService;

class ProcurementController extends Controller
{
    public function __construct(ProcurementService $procurementService)
    {
        parent::__construct($procurementService);

        $this->bladeFolder = request()->routeIs('role.procurement-cane-prices.*')
            ? 'ProcurementCanePrice'
            : 'ProcurementSeason';
    }
}
