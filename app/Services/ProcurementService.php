<?php

namespace App\Services;

use App\Repositories\ProcurementRepository;

class ProcurementService extends Common
{
    private ProcurementRepository $procurementRepository;

    public function __construct(ProcurementRepository $repository)
    {
        parent::__construct($repository);
        $this->procurementRepository = $repository;
    }

    public function getSeasons(?int $factoryId = null): array
    {
        return $this->procurementRepository->getSeasons($factoryId);
    }

    public function getCanePrices(?int $seasonId = null): array
    {
        return $this->procurementRepository->getCanePrices($seasonId);
    }

    public function getCapacityChanges(int $seasonId): array
    {
        return $this->procurementRepository->getCapacityChanges($seasonId);
    }

    public function getProcurementAreas(?int $factoryId = null): array
    {
        return $this->procurementRepository->getProcurementAreas($factoryId);
    }
}
