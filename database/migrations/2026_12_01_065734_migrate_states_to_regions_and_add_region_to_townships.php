
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename states to regions.
        Schema::rename('states', 'regions');

        // Add the new region relationship.
        Schema::table('townships', function (Blueprint $table) {
            $table->unsignedBigInteger('region_id')
                ->nullable()
                ->after('district_id');
        });

        // Map each township to its region through its existing district.
        DB::statement("
            UPDATE townships AS t
            INNER JOIN districts AS d ON d.id = t.district_id
            SET t.region_id = d.state_id
        ");

        // Ensure every township has been mapped.
        $unmappedCount = DB::table('townships')
            ->whereNull('region_id')
            ->count();

        if ($unmappedCount > 0) {
            throw new RuntimeException(
                "{$unmappedCount} townships could not be mapped to a region."
            );
        }

        // Make region_id required and add its foreign key.
        Schema::table('townships', function (Blueprint $table) {
            $table->unsignedBigInteger('region_id')
                ->nullable(false)
                ->change();

            $table->index(
                ['region_id', 'name'],
                'townships_region_id_name_index'
            );

            $table->foreign('region_id', 'townships_region_id_foreign')
                ->references('id')
                ->on('regions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Remove the new relationship.
        Schema::table('townships', function (Blueprint $table) {
            $table->dropForeign('townships_region_id_foreign');
            $table->dropIndex('townships_region_id_name_index');
            $table->dropColumn('region_id');
        });

        // Restore the original table name.
        Schema::rename('regions', 'states');
    }
};
