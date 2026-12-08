
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Protect location master data from accidental deletion.
     *
     * Each entry contains:
     * table, column, referenced table, existing foreign key name.
     */
    private array $protectedForeignKeys = [
        ['regions', 'country_id', 'countries', 'states_country_id_foreign'],
        ['districts', 'state_id', 'regions', 'districts_state_id_foreign'],
        ['wards', 'township_id', 'townships', 'wards_township_id_foreign'],
        ['streets', 'ward_id', 'wards', 'streets_ward_id_foreign'],
        ['villages', 'township_id', 'townships', 'villages_township_id_foreign'],
    ];

    public function up(): void
    {
        foreach ($this->protectedForeignKeys as [$tableName, $column, $referencedTable, $foreignKeyName]) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $foreignKeyName) {
                $table->dropForeign($foreignKeyName);

                $table->foreign($column, $foreignKeyName)
                    ->references('id')
                    ->on($referencedTable)
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->protectedForeignKeys as [$tableName, $column, $referencedTable, $foreignKeyName]) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $foreignKeyName) {
                $table->dropForeign($foreignKeyName);

                $table->foreign($column, $foreignKeyName)
                    ->references('id')
                    ->on($referencedTable)
                    ->cascadeOnDelete();
            });
        }
    }
};
