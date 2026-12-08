
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->foreignId('procurement_season_id')
                ->nullable()
                ->after('factory_id')
                ->constrained('procurement_seasons')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('procurement_season_id');
        });
    }
};
 