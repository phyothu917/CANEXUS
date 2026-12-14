<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->foreignId('transport_team_id')
                ->nullable()
                ->after('township_id')
                ->constrained('transport_teams')
                ->restrictOnDelete();
            $table->timestamp('transport_assigned_at')->nullable()->after('transport_team_id');
            $table->foreignId('transport_assigned_by')
                ->nullable()
                ->after('transport_assigned_at')
                ->constrained('users')
                ->restrictOnDelete();

            $table->index('transport_team_id');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transport_assigned_by');
            $table->dropConstrainedForeignId('transport_team_id');
            $table->dropColumn('transport_assigned_at');
        });
    }
};
