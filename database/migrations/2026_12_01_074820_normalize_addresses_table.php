<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create a dedicated township index first.
        // This allows MySQL to safely remove the old composite index,
        // which currently supports the township foreign key.
        if (! $this->hasIndex('addresses', 'addresses_township_id_index')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->index(
                    'township_id',
                    'addresses_township_id_index'
                );
            });
        }

        // 2. Remove the old composite index if it still exists.
        if ($this->hasIndex('addresses', 'addresses_township_id_ward_id_index')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropIndex('addresses_township_id_ward_id_index');
            });
        }

        // 3. Drop foreign keys that reference columns being removed, or that
        // need to be recreated with different delete behaviour.
        foreach ([
            'addresses_country_id_foreign',
            'addresses_state_id_foreign',
            'addresses_district_id_foreign',
            'addresses_ward_id_foreign',
            'addresses_street_id_foreign',
        ] as $foreignKey) {
            $this->dropForeignKeyIfExists('addresses', $foreignKey);
        }

        // 4. Remove redundant geographic and old address columns.
        $obsoleteColumns = array_values(array_filter(
            [
                'country_id',
                'state_id',
                'district_id',
                'address_line_2',
                'building_name',
                'unit_number',
                'landmark',
                'is_default',
            ],
            fn (string $column): bool => Schema::hasColumn('addresses', $column)
        ));

        if ($obsoleteColumns !== []) {
            Schema::table('addresses', function (Blueprint $table) use ($obsoleteColumns) {
                $table->dropColumn($obsoleteColumns);
            });
        }

        // 5. Rename the main address field.
        if (
            Schema::hasColumn('addresses', 'address_line_1')
            && ! Schema::hasColumn('addresses', 'address_line')
        ) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->renameColumn(
                    'address_line_1',
                    'address_line'
                );
            });
        }

        $hasVillageColumn = Schema::hasColumn('addresses', 'village_id');
        $hasWardForeignKey = $this->hasForeignKey('addresses', 'addresses_ward_id_foreign');
        $hasStreetForeignKey = $this->hasForeignKey('addresses', 'addresses_street_id_foreign');
        $hasVillageForeignKey = $this->hasForeignKey('addresses', 'addresses_village_id_foreign');

        // 6. Add the village reference and restore the geographic foreign keys.
        Schema::table('addresses', function (Blueprint $table) use (
            $hasVillageColumn,
            $hasWardForeignKey,
            $hasStreetForeignKey,
            $hasVillageForeignKey
        ) {
            if (! $hasVillageColumn) {
                $table->foreignId('village_id')
                    ->nullable()
                    ->after('street_id');
            }

            if (! $hasWardForeignKey) {
                $table->foreign('ward_id', 'addresses_ward_id_foreign')
                    ->references('id')
                    ->on('wards')
                    ->restrictOnDelete();
            }

            if (! $hasStreetForeignKey) {
                $table->foreign('street_id', 'addresses_street_id_foreign')
                    ->references('id')
                    ->on('streets')
                    ->restrictOnDelete();
            }

            if (! $hasVillageForeignKey) {
                $table->foreign('village_id', 'addresses_village_id_foreign')
                    ->references('id')
                    ->on('villages')
                    ->restrictOnDelete();
            }
        });

        // 7. Exactly one geographic reference must be populated.
        $checkConstraintExists = DB::table('information_schema.table_constraints')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('table_name', 'addresses')
            ->where('constraint_name', 'addresses_one_location_check')
            ->exists();

        if (! $checkConstraintExists) {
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
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This address normalization migration cannot be automatically reversed.'
        );
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $indexData): bool => strtolower($indexData['name']) === strtolower($index)
        );
    }

    private function hasForeignKey(string $table, string $foreignKey): bool
    {
        return collect(Schema::getForeignKeys($table))->contains(
            fn (array $foreignKeyData): bool => strtolower($foreignKeyData['name']) === strtolower($foreignKey)
        );
    }

    private function dropForeignKeyIfExists(string $table, string $foreignKey): void
    {
        if (! $this->hasForeignKey($table, $foreignKey)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($foreignKey) {
            $table->dropForeign($foreignKey);
        });
    }
};
