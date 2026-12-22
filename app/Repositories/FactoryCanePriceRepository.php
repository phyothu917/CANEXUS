<?php

namespace App\Repositories;

use App\Contracts\FactoryCanePriceInterface;
use App\Models\FactoryCanePrice;
use Carbon\CarbonInterface;

class FactoryCanePriceRepository extends BaseRepository implements FactoryCanePriceInterface
{
    public function __construct()
    {
        parent::__construct('FactoryCanePrice');
    }

    public function findEffectiveForFactory(
        int $factoryId,
        CarbonInterface $effectiveAt
    ): ?FactoryCanePrice {
        return FactoryCanePrice::query()
            ->whereHas(
                'procurementSeason',
                fn ($query) => $query->where('factory_id', $factoryId)
            )
            ->where('effective_from', '<=', $effectiveAt)
            ->where(function ($query) use ($effectiveAt) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $effectiveAt);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }
}
