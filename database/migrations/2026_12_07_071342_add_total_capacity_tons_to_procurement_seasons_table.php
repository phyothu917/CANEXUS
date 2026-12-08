
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_seasons', function (Blueprint $table) {
            $table->decimal('total_capacity_tons', 12, 2)
                ->nullable()
                ->after('ending_date');
        });
    }

    public function down(): void
    {
        Schema::table('procurement_seasons', function (Blueprint $table) {
            $table->dropColumn('total_capacity_tons');
        });
    }
};
