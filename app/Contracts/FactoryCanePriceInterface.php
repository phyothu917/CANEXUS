<?php

namespace App\Contracts;

use App\Models\FactoryCanePrice;
use Carbon\CarbonInterface;

interface FactoryCanePriceInterface extends BaseInterface
{
    public function findEffectiveForFactory(
        int $factoryId,
        CarbonInterface $effectiveAt
    ): ?FactoryCanePrice;
}
