<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('supply_requests', 'estimated_currency')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->string('estimated_currency', 3)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('supply_requests', 'estimated_currency')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->dropColumn('estimated_currency');
            });
        }
    }
};
