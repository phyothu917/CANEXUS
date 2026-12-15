<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('factory_cost_settings', 'township_id')) {
            Schema::table('factory_cost_settings', function (Blueprint $table) {
                $table->foreignId('township_id')
                    ->nullable()
                    ->constrained('townships')
                    ->restrictOnDelete();
            });

            Schema::table('factory_cost_settings', function (Blueprint $table) {
                $table->index(
                    ['factory_id', 'township_id', 'cost_type', 'is_active', 'effective_from'],
                    'factory_cost_settings_township_lookup_index'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('factory_cost_settings', 'township_id')) {
            Schema::table('factory_cost_settings', function (Blueprint $table) {
                $table->dropIndex('factory_cost_settings_township_lookup_index');
                $table->dropConstrainedForeignId('township_id');
            });
        }
    }
};
