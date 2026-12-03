
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('townships', function (Blueprint $table) {
            $table->dropForeign('townships_district_id_foreign');

            $table->dropIndex('townships_district_id_name_index');

            $table->dropColumn('district_id');
        });
    }

    public function down(): void
    {
        // The original township-to-district mapping cannot be
        // reconstructed from region_id alone.
        // Restore this relationship from a backup if rollback is needed.

        throw new RuntimeException(
            'Cannot automatically restore district_id because its original mapping is not available.'
        );
    }
};
