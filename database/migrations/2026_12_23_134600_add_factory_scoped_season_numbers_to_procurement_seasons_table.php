<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_seasons', function (Blueprint $table) {
            $table->unsignedSmallInteger('season_number')->default(1);
        });

        $seasonsByFactory = DB::table('procurement_seasons')
            ->orderBy('factory_id')
            ->orderBy('starting_date')
            ->orderBy('id')
            ->get(['id', 'factory_id'])
            ->groupBy('factory_id');

        foreach ($seasonsByFactory as $factorySeasons) {
            foreach ($factorySeasons->values() as $index => $season) {
                DB::table('procurement_seasons')
                    ->where('id', $season->id)
                    ->update(['season_number' => $index + 1]);
            }
        }

        Schema::table('procurement_seasons', function (Blueprint $table) {
            $table->unique(
                ['factory_id', 'season_number'],
                'procurement_seasons_factory_season_number_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('procurement_seasons', function (Blueprint $table) {
            $table->dropUnique('procurement_seasons_factory_season_number_unique');
            $table->dropColumn('season_number');
        });
    }
};
