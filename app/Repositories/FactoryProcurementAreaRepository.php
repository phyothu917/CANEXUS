<?php

namespace App\Repositories;

use App\Contracts\FactoryProcurementAreaInterface;

class FactoryProcurementAreaRepository extends BaseRepository implements FactoryProcurementAreaInterface
{
    public function __construct()
    {
        parent::__construct('FactoryProcurementArea');
    }
}
