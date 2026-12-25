<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->decimal('cancelled_quantity', 12, 2)->nullable()->after('cancelled_by');
            $table->text('cancellation_reason')->nullable()->after('cancelled_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropColumn(['cancelled_quantity', 'cancellation_reason']);
        });
    }
};
