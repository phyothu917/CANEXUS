<?php

namespace Tests\Unit\Repositories;

use App\Models\SupplyRequest;
use App\Repositories\SupplyRequestRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SupplyRequestRepositoryTest extends TestCase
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

        Schema::create('master_data_items', function (Blueprint $table) {
            $table->id();
            $table->string('key');
        });

        Schema::create('transport_teams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_id');
            $table->string('name');
            $table->unsignedBigInteger('status_id');
        });

        Schema::create('transport_team_areas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transport_team_id');
            $table->unsignedBigInteger('township_id');
            $table->unsignedBigInteger('status_id');
        });
    }

    public function test_it_returns_only_active_factory_teams_covering_the_request_township(): void
    {
        DB::table('master_data_items')->insert([
            ['id' => 1, 'key' => 'active'],
            ['id' => 2, 'key' => 'inactive'],
        ]);

        DB::table('transport_teams')->insert([
            ['id' => 1, 'factory_id' => 6, 'name' => 'Eligible A', 'status_id' => 1],
            ['id' => 2, 'factory_id' => 6, 'name' => 'No area', 'status_id' => 1],
            ['id' => 3, 'factory_id' => 6, 'name' => 'Wrong area', 'status_id' => 1],
            ['id' => 4, 'factory_id' => 6, 'name' => 'Inactive team', 'status_id' => 2],
            ['id' => 5, 'factory_id' => 8, 'name' => 'Other factory', 'status_id' => 1],
            ['id' => 6, 'factory_id' => 6, 'name' => 'Inactive area', 'status_id' => 1],
        ]);

        DB::table('transport_team_areas')->insert([
            ['id' => 1, 'transport_team_id' => 1, 'township_id' => 239, 'status_id' => 1],
            ['id' => 2, 'transport_team_id' => 3, 'township_id' => 240, 'status_id' => 1],
            ['id' => 3, 'transport_team_id' => 4, 'township_id' => 239, 'status_id' => 1],
            ['id' => 4, 'transport_team_id' => 5, 'township_id' => 239, 'status_id' => 1],
            ['id' => 5, 'transport_team_id' => 6, 'township_id' => 239, 'status_id' => 2],
        ]);

        $supplyRequest = new SupplyRequest();
        $supplyRequest->forceFill([
            'factory_id' => 6,
            'township_id' => 239,
        ]);

        $repository = new SupplyRequestRepository();
        $eligibleTeams = $repository->getEligibleTransportTeamsForSupplyRequest($supplyRequest);

        $this->assertSame([1], $eligibleTeams->modelKeys());
        $this->assertNotNull($repository->getEligibleTransportTeamForSupplyRequest(1, $supplyRequest));
        $this->assertNull($repository->getEligibleTransportTeamForSupplyRequest(2, $supplyRequest));
        $this->assertNull($repository->getEligibleTransportTeamForSupplyRequest(5, $supplyRequest));
    }
}
