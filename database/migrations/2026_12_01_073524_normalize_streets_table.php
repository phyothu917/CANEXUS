
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('streets', function (Blueprint $table) {
            // Remove the old township relationship.
            $table->dropForeign('streets_township_id_foreign');

            // Remove the old township-based index.
            $table->dropIndex('streets_township_id_name_index');

            // Remove the old ward foreign key.
            $table->dropForeign('streets_ward_id_foreign');

            // Remove township_id column.
            $table->dropColumn('township_id');

            // Make ward_id required.
            $table->unsignedBigInteger('ward_id')
                ->nullable(false)
                ->change();

            // Create a new ward-based index.
            $table->index(
                ['ward_id', 'name'],
                'streets_ward_id_name_index'
            );

            // Recreate the ward foreign key with CASCADE.
            $table->foreign('ward_id', 'streets_ward_id_foreign')
                ->references('id')
                ->on('wards')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Cannot automatically restore township_id because the original street-to-township mapping is unavailable.'
        );
    }
};
