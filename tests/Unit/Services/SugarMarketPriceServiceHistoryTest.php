<?php

namespace Tests\Unit\Services;

use App\Contracts\SugarMarketPriceInterface;
use App\Services\SugarMarketPriceService;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class SugarMarketPriceServiceHistoryTest extends TestCase
{
    public function test_month_filter_uses_calendar_month_bounds(): void
    {
        $repository = Mockery::mock(SugarMarketPriceInterface::class);
        $paginator = new LengthAwarePaginator([], 0, 20);

        $repository->shouldReceive('getHistory')
            ->once()
            ->with('2024-02-01', '2024-02-29', null, null, 20)
            ->andReturn($paginator);

        $service = new SugarMarketPriceService($repository);

        $this->assertSame(
            $paginator,
            $service->getHistory(month: '2024-02')
        );
    }

    public function test_invalid_month_filter_is_rejected(): void
    {
        $repository = Mockery::mock(SugarMarketPriceInterface::class);
        $repository->shouldNotReceive('getHistory');

        $service = new SugarMarketPriceService($repository);

        $this->expectException(InvalidArgumentException::class);

        $service->getHistory(month: '2026-13');
    }
}
