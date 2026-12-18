<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface SugarMarketPriceInterface extends BaseInterface
{
    public function getLatestPrices(): Collection;

    public function getHistory(
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $productName = null,
        ?string $marketLabel = null,
        int $perPage = 20
    ): LengthAwarePaginator;

    public function upsertValidatedBatch(array $records): int;
}
