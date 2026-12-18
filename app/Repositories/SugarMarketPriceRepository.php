<?php

namespace App\Repositories;

use App\Contracts\SugarMarketPriceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class SugarMarketPriceRepository extends BaseRepository implements SugarMarketPriceInterface
{
    private const UPSERT_CHUNK_SIZE = 50;

    public function __construct()
    {
        parent::__construct('SugarMarketPrice');
    }

    public function getLatestPrices(): Collection
    {
        $latestReportDate = $this->model->newQuery()->max('report_date');

        if ($latestReportDate === null) {
            return $this->model->newCollection();
        }

        return $this->query()
            ->where('report_date', $latestReportDate)
            ->orderBy('market_label')
            ->orderBy('product_name')
            ->get();
    }

    public function getHistory(
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $productName = null,
        ?string $marketLabel = null,
        int $perPage = 20
    ): LengthAwarePaginator {
        $query = $this->query()
            ->orderByDesc('report_date')
            ->orderBy('id');

        if ($fromDate !== null) {
            $query->whereDate('report_date', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $query->whereDate('report_date', '<=', $toDate);
        }

        if ($productName !== null) {
            $query->where('product_name', $productName);
        }

        if ($marketLabel !== null) {
            $query->where('market_label', $marketLabel);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function upsertValidatedBatch(array $records): int
    {
        if ($records === []) {
            return 0;
        }

        $updatedColumns = [
            'product_name',
            'previous_week_price',
            'current_week_price',
            'unit_label',
            'market_label',
            'trend_label',
            'remark',
            'source_url',
            'fetched_at',
            'updated_at',
        ];

        $affectedRows = 0;

        foreach (array_chunk($records, self::UPSERT_CHUNK_SIZE) as $chunk) {
            $affectedRows += $this->model->newQuery()->upsert(
                $chunk,
                ['source_identity_hash'],
                $updatedColumns
            );
        }

        return $affectedRows;
    }
}
