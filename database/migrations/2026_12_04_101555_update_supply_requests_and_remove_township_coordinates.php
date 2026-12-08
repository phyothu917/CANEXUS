<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->foreignId('township_id')
                ->nullable()
                ->after('factory_id')
                ->constrained('townships')
                ->nullOnDelete();

            $table->renameColumn(
                'estimated_distance_km',
                'estimated_distance_miles'
            );
        });

        Schema::table('townships', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::table('townships', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('supply_requests', function (Blueprint $table) {
            $table->renameColumn(
                'estimated_distance_miles',
                'estimated_distance_km'
            );

            $table->dropConstrainedForeignId('township_id');
        });
    }
};
