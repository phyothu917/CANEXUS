<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Allow addresses without geographic references,
     * while preventing multiple geographic references.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE addresses
            DROP CHECK addresses_one_location_check
        ");

        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT addresses_one_location_check
            CHECK (
                (township_id IS NOT NULL) +
                (ward_id IS NOT NULL) +
                (street_id IS NOT NULL) <= 1
            )
        ");
    }

    /**
     * Restore the original constraint safely.
     */
    public function down(): void
    {
        $addressesWithoutLocation = DB::table('addresses')
            ->whereNull('township_id')
            ->whereNull('ward_id')
            ->whereNull('street_id')
            ->count();

        if ($addressesWithoutLocation > 0) {
            throw new \RuntimeException(
                'Cannot reverse this migration: some addresses have no geographic reference.'
            );
        }

        DB::statement("
            ALTER TABLE addresses
            DROP CHECK addresses_one_location_check
        ");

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
};
