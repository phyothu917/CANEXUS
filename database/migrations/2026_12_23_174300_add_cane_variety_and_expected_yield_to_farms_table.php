<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->string('cane_variety')->nullable()->after('farm_size_unit');
            $table->decimal('expected_yield', 12, 2)->nullable()->after('cane_variety');
        });
    }

    public function down(): void
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->dropColumn(['expected_yield', 'cane_variety']);
        });
    }
};
