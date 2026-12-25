<?php

namespace Tests\Unit\Models;

use App\Models\TripAssignment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TripAssignmentCurrentUseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('master_data_items', function (Blueprint $table): void {
            $table->id();
            $table->string('key');
        });

        Schema::create('trip_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('status_id');
        });
    }

    public function test_only_trips_in_transit_or_arrived_are_currently_in_use(): void
    {
        $statusIds = collect(['assigned', 'in_transit', 'arrived', 'delivered'])
            ->mapWithKeys(fn (string $key): array => [
                $key => DB::table('master_data_items')->insertGetId(['key' => $key]),
            ]);

        foreach ($statusIds as $statusId) {
            DB::table('trip_assignments')->insert(['status_id' => $statusId]);
        }

        $currentlyInUseIds = TripAssignment::query()
            ->currentlyInUse()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame([2, 3], $currentlyInUseIds);
    }

    public function test_in_transit_scope_excludes_arrived_trips(): void
    {
        $statusIds = collect(['assigned', 'in_transit', 'arrived'])
            ->mapWithKeys(fn (string $key): array => [
                $key => DB::table('master_data_items')->insertGetId(['key' => $key]),
            ]);

        foreach ($statusIds as $statusId) {
            DB::table('trip_assignments')->insert(['status_id' => $statusId]);
        }

        $inTransitIds = TripAssignment::query()
            ->inTransit()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame([2], $inTransitIds);
    }
}
