
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->dropForeign('districts_state_id_foreign');
            $table->dropIndex('districts_state_id_name_index');

            $table->renameColumn('state_id', 'region_id');
        });

        Schema::table('districts', function (Blueprint $table) {
            $table->foreign('region_id', 'districts_region_id_foreign')
                ->references('id')
                ->on('regions')
                ->restrictOnDelete();

            $table->index(
                ['region_id', 'name'],
                'districts_region_id_name_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->dropForeign('districts_region_id_foreign');
            $table->dropIndex('districts_region_id_name_index');

            $table->renameColumn('region_id', 'state_id');
        });

        Schema::table('districts', function (Blueprint $table) {
            $table->foreign('state_id', 'districts_state_id_foreign')
                ->references('id')
                ->on('regions')
                ->restrictOnDelete();

            $table->index(
                ['state_id', 'name'],
                'districts_state_id_name_index'
            );
        });
    }
};
