<?php

namespace App\Services;

use App\Contracts\FactoryInterface;

class FactoryService extends Common
{
    public function __construct(FactoryInterface $factory)
    {
        parent::__construct($factory);
    }
}
