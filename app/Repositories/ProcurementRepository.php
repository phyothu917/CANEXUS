<?php

namespace App\Repositories;

use App\Contracts\ProcurementInterface;
use App\Models\CapacityChangeHistory;
use App\Models\FactoryCanePrice;
use App\Models\FactoryProcurementArea;
use App\Models\ProcurementSeason;

class ProcurementRepository extends BaseRepository implements ProcurementInterface
{
    public function __construct()
    {
        parent::__construct('ProcurementSeason');
    }

    public function getSeasons(?int $factoryId = null): array
    {
        return ProcurementSeason::query()
            ->when($factoryId, fn ($query) => $query->where('factory_id', $factoryId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function getCanePrices(?int $seasonId = null): array
    {
        return FactoryCanePrice::query()
            ->when($seasonId, fn ($query) => $query->where('procurement_season_id', $seasonId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function getCapacityChanges(int $seasonId): array
    {
        return CapacityChangeHistory::query()
            ->where('procurement_season_id', $seasonId)
            ->orderByDesc('created_at')
            ->get()
            ->all();
    }

    public function getProcurementAreas(?int $factoryId = null): array
    {
        return FactoryProcurementArea::query()
            ->when($factoryId, fn ($query) => $query->where('factory_id', $factoryId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

}
