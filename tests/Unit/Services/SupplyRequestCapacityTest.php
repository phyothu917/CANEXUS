<?php

namespace Tests\Unit\Services;

use App\Contracts\SupplyRequestInterface;
use App\Models\Factory;
use App\Models\ProcurementSeason;
use App\Models\Role;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use App\Services\FarmerNotificationService;
use App\Services\SupplyRequestEstimateService;
use App\Services\SupplyRequestService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class SupplyRequestCapacityTest extends TestCase
{
    public function test_estimate_rejects_quantity_above_remaining_season_capacity(): void
    {
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 50]),
        ]));

        $factory = new Factory(['is_active' => true]);
        $repository = Mockery::mock(SupplyRequestInterface::class);
        $repository->shouldReceive('getLatestProcurementSeason')
            ->once()
            ->with($factory)
            ->andReturn($season);

        $estimateService = Mockery::mock(SupplyRequestEstimateService::class);
        $estimateService->shouldNotReceive('calculate');
        $service = new SupplyRequestService(
            $repository,
            $estimateService,
            Mockery::mock(FarmerNotificationService::class)
        );
        $farmer = (new User())->setRelation('role', new Role(['name' => 'user']));

        try {
            $service->estimateForFactory($farmer, $factory, new Township(), 50.01, '2026-12-24');
            $this->fail('An estimate above remaining capacity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Only 50.00 tons of seasonal capacity remain. Reduce the requested quantity to continue.',
                $exception->errors()['requested_quantity'][0]
            );
        }
    }

    public function test_estimate_allows_quantity_equal_to_remaining_season_capacity(): void
    {
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 50]),
        ]));

        $factory = new Factory(['is_active' => true]);
        $township = new Township();
        $repository = Mockery::mock(SupplyRequestInterface::class);
        $repository->shouldReceive('getLatestProcurementSeason')
            ->once()
            ->with($factory)
            ->andReturn($season);

        $estimateService = Mockery::mock(SupplyRequestEstimateService::class);
        $estimateService->shouldReceive('calculate')
            ->once()
            ->with($factory, $township, 50.0, '2026-12-24')
            ->andReturn(['requested_quantity' => 50.0]);

        $service = new SupplyRequestService(
            $repository,
            $estimateService,
            Mockery::mock(FarmerNotificationService::class)
        );
        $farmer = (new User())->setRelation('role', new Role(['name' => 'user']));

        $this->assertSame(
            ['requested_quantity' => 50.0],
            $service->estimateForFactory($farmer, $factory, $township, 50.0, '2026-12-24')
        );
    }
}
