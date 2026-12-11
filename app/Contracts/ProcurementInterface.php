<?php

namespace App\Contracts;

interface ProcurementInterface extends BaseInterface
{
    public function getSeasons(?int $factoryId = null): array;

    public function getCanePrices(?int $seasonId = null): array;

    public function getCapacityChanges(int $seasonId): array;

    public function getProcurementAreas(?int $factoryId = null): array;
}
