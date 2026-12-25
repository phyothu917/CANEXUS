<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('supply_requests', 'transport_start_date')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->date('transport_start_date')->nullable();
            });
        }

        if (! Schema::hasColumn('supply_requests', 'transport_end_date')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->date('transport_end_date')->nullable();
            });
        }

        if (Schema::hasColumn('supply_requests', 'transport_scheduled_at')) {
            DB::table('supply_requests')
                ->whereNotNull('transport_scheduled_at')
                ->update([
                    'transport_start_date' => DB::raw('DATE(transport_scheduled_at)'),
                    'transport_end_date' => DB::raw('DATE(transport_scheduled_at)'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropColumn(['transport_start_date', 'transport_end_date']);
        });
    }
};
