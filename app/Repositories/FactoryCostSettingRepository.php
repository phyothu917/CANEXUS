<?php

namespace App\Repositories;

use App\Contracts\FactoryCostSettingInterface;

class FactoryCostSettingRepository extends BaseRepository implements FactoryCostSettingInterface
{
    public function __construct()
    {
        parent::__construct('FactoryCostSetting');
    }
}
