<?php

namespace App\Services;

use App\Contracts\FactoryProcurementAreaInterface;

class FactoryProcurementAreaService extends Common
{
    public function __construct(FactoryProcurementAreaInterface $repository)
    {
        parent::__construct($repository);
    }
}
