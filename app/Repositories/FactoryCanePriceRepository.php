<?php

namespace App\Repositories;

use App\Contracts\FactoryCanePriceInterface;

class FactoryCanePriceRepository extends BaseRepository implements FactoryCanePriceInterface
{
    public function __construct()
    {
        parent::__construct('FactoryCanePrice');
    }
}
