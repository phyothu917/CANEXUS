
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Regions → Countries
        // Preserve the existing legacy constraint name.
        Schema::table('regions', function (Blueprint $table) {
            $table->dropForeign('states_country_id_foreign');

            $table->foreign('country_id', 'states_country_id_foreign')
                ->references('id')
                ->on('countries')
                ->restrictOnDelete();
        });

        // Districts → Regions
        Schema::table('districts', function (Blueprint $table) {
            $table->dropForeign('districts_state_id_foreign');

            $table->foreign('state_id', 'districts_state_id_foreign')
                ->references('id')
                ->on('regions')
                ->restrictOnDelete();
        });

        // Wards → Townships
        Schema::table('wards', function (Blueprint $table) {
            $table->dropForeign('wards_township_id_foreign');

            $table->foreign('township_id', 'wards_township_id_foreign')
                ->references('id')
                ->on('townships')
                ->restrictOnDelete();
        });

        // Streets → Wards
        Schema::table('streets', function (Blueprint $table) {
            $table->dropForeign('streets_ward_id_foreign');

            $table->foreign('ward_id', 'streets_ward_id_foreign')
                ->references('id')
                ->on('wards')
                ->restrictOnDelete();
        });

        // Villages → Townships
        Schema::table('villages', function (Blueprint $table) {
            $table->dropForeign('villages_township_id_foreign');

            $table->foreign('township_id', 'villages_township_id_foreign')
                ->references('id')
                ->on('townships')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Restore the original CASCADE rules if rolled back.

        Schema::table('regions', function (Blueprint $table) {
            $table->dropForeign('states_country_id_foreign');

            $table->foreign('country_id', 'states_country_id_foreign')
                ->references('id')
                ->on('countries')
                ->cascadeOnDelete();
        });

        Schema::table('districts', function (Blueprint $table) {
            $table->dropForeign('districts_state_id_foreign');

            $table->foreign('state_id', 'districts_state_id_foreign')
                ->references('id')
                ->on('regions')
                ->cascadeOnDelete();
        });

        Schema::table('wards', function (Blueprint $table) {
            $table->dropForeign('wards_township_id_foreign');

            $table->foreign('township_id', 'wards_township_id_foreign')
                ->references('id')
                ->on('townships')
                ->cascadeOnDelete();
        });

        Schema::table('streets', function (Blueprint $table) {
            $table->dropForeign('streets_ward_id_foreign');

            $table->foreign('ward_id', 'streets_ward_id_foreign')
                ->references('id')
                ->on('wards')
                ->cascadeOnDelete();
        });

        Schema::table('villages', function (Blueprint $table) {
            $table->dropForeign('villages_township_id_foreign');

            $table->foreign('township_id', 'villages_township_id_foreign')
                ->references('id')
                ->on('townships')
                ->cascadeOnDelete();
        });
    }
};
