
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->foreignId('farm_id')
                ->nullable()
                ->after('farmer_id')
                ->constrained('farms')
                ->nullOnDelete();

            $table->string('farm_name_snapshot')
                ->nullable()
                ->after('farm_id');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropForeign(['farm_id']);

            $table->dropColumn([
                'farm_id',
                'farm_name_snapshot',
            ]);
        });
    }
};
