<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First, create a normal index to keep supporting the foreign key.
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->index(
                'vehicle_id',
                'transport_team_members_vehicle_id_index'
            );
        });

        // Then remove the unique restriction.
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->dropUnique('transport_team_members_vehicle_unique');
        });
    }

    public function down(): void
    {
        // Restore the unique constraint first.
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->unique(
                'vehicle_id',
                'transport_team_members_vehicle_unique'
            );
        });

        // Remove the ordinary index after the unique index is restored.
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->dropIndex('transport_team_members_vehicle_id_index');
        });
    }
};
