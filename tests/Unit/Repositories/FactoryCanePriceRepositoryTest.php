<?php

namespace Tests\Unit\Repositories;

use App\Repositories\FactoryCanePriceRepository;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryCanePriceRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('procurement_seasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_id');
        });

        Schema::create('factory_cane_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('procurement_season_id');
            $table->decimal('price_per_ton', 14, 2);
            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();
        });
    }

    public function test_it_returns_the_latest_price_effective_for_the_factory_and_date(): void
    {
        DB::table('procurement_seasons')->insert([
            ['id' => 1, 'factory_id' => 6],
            ['id' => 2, 'factory_id' => 8],
        ]);

        DB::table('factory_cane_prices')->insert([
            [
                'id' => 1,
                'procurement_season_id' => 1,
                'price_per_ton' => 100000,
                'effective_from' => '2026-12-01 00:00:00',
                'effective_until' => '2026-12-20 23:59:59',
            ],
            [
                'id' => 2,
                'procurement_season_id' => 1,
                'price_per_ton' => 155000,
                'effective_from' => '2026-12-17 10:10:00',
                'effective_until' => null,
            ],
            [
                'id' => 3,
                'procurement_season_id' => 1,
                'price_per_ton' => 200000,
                'effective_from' => '2026-12-23 00:00:00',
                'effective_until' => null,
            ],
            [
                'id' => 4,
                'procurement_season_id' => 2,
                'price_per_ton' => 300000,
                'effective_from' => '2026-12-01 00:00:00',
                'effective_until' => null,
            ],
        ]);

        $price = (new FactoryCanePriceRepository())->findEffectiveForFactory(
            6,
            Carbon::parse('2026-12-22')
        );

        $this->assertNotNull($price);
        $this->assertSame(2, $price->id);
        $this->assertSame('155000.00', $price->price_per_ton);
    }
}
