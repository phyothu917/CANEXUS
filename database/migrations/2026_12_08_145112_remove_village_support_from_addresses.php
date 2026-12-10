
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Remove the existing four-location check constraint.
        DB::statement("
            ALTER TABLE addresses
            DROP CHECK addresses_one_location_check
        ");

        // Remove the Village foreign key and column from addresses.
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropForeign('addresses_village_id_foreign');
            $table->dropColumn('village_id');
        });

        // Remove the Village table.
        Schema::dropIfExists('villages');

        // Require exactly one of the remaining three location references.
        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT addresses_one_location_check
            CHECK (
                (township_id IS NOT NULL) +
                (ward_id IS NOT NULL) +
                (street_id IS NOT NULL) = 1
            )
        ");
    }

    public function down(): void
    {
        // Remove the three-location check constraint.
        DB::statement("
            ALTER TABLE addresses
            DROP CHECK addresses_one_location_check
        ");

        // Restore the Village table.
        Schema::create('villages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('township_id')
                ->constrained('townships')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('name_local')->nullable();
            $table->string('slug')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();

            $table->unique(
                ['township_id', 'name'],
                'villages_township_id_name_unique'
            );
        });

        // Restore the Village reference in addresses.
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreignId('village_id')
                ->nullable()
                ->after('street_id')
                ->constrained('villages')
                ->restrictOnDelete();
        });

        // Restore the original four-location check constraint.
        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT addresses_one_location_check
            CHECK (
                (township_id IS NOT NULL) +
                (ward_id IS NOT NULL) +
                (street_id IS NOT NULL) +
                (village_id IS NOT NULL) = 1
            )
        ");
    }
};
