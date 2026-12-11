<?php

namespace App\Services;

use App\Contracts\FactoryCanePriceInterface;

class FactoryCanePriceService extends Common
{
    public function __construct(FactoryCanePriceInterface $repository)
    {
        parent::__construct($repository);
    }
}
