<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dateTime('transport_scheduled_at')->nullable()->after('transport_assigned_by');
            $table->text('transport_note')->nullable()->after('transport_scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropColumn(['transport_scheduled_at', 'transport_note']);
        });
    }
};
