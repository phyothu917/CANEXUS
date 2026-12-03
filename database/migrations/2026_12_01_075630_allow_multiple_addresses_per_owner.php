<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The addressable morph index is created by the original addresses
        // table migration. Only the unique constraint needs to be removed.
        if ($this->hasIndex('addresses', 'addresses_addressable_unique')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropUnique('addresses_addressable_unique');
            });
        }

        $hasAddressableIndex = collect(Schema::getIndexes('addresses'))->contains(
            fn (array $index): bool => ! $index['unique']
                && $index['columns'] === ['addressable_type', 'addressable_id']
        );

        if (! $hasAddressableIndex) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->index(
                    ['addressable_type', 'addressable_id'],
                    'addresses_addressable_index'
                );
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Cannot restore the unique constraint automatically because multiple addresses may exist.'
        );
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $indexData): bool => strtolower($indexData['name']) === strtolower($index)
        );
    }
};
