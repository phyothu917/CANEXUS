<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryCostSettingService;

class FactoryCostSettingController extends Controller
{
    public function __construct(FactoryCostSettingService $costSettingService)
    {
        parent::__construct($costSettingService);
        $this->bladeFolder = 'FactoryCostSetting';
    }
}
