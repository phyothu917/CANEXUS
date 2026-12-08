
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foreign keys that must protect CANEXUS business records.
     */
    private array $protectedForeignKeys = [
        ['factories', 'user_id', 'users'],

        ['factory_memberships', 'factory_id', 'factories'],
        ['factory_memberships', 'user_id', 'users'],

        ['supply_requests', 'farmer_id', 'users'],
        ['supply_requests', 'factory_id', 'factories'],

        ['supply_request_payment_details', 'supply_request_id', 'supply_requests'],
        ['supply_request_status_history', 'supply_request_id', 'supply_requests'],

        ['factory_cost_settings', 'factory_id', 'factories'],

        ['factory_procurement_distances', 'factory_id', 'factories'],
        ['factory_procurement_distances', 'township_id', 'townships'],

        ['factory_procurement_areas', 'factory_id', 'factories'],
        ['factory_procurement_areas', 'region_id', 'regions'],

        ['farms', 'user_id', 'users'],

        ['factory_join_requests', 'factory_id', 'factories'],
        ['factory_join_requests', 'user_id', 'users'],
    ];

    public function up(): void
    {
        foreach ($this->protectedForeignKeys as [$tableName, $column, $referencedTable]) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable) {
                $table->dropForeign([$column]);

                $table->foreign($column)
                    ->references('id')
                    ->on($referencedTable)
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->protectedForeignKeys as [$tableName, $column, $referencedTable]) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable) {
                $table->dropForeign([$column]);

                $table->foreign($column)
                    ->references('id')
                    ->on($referencedTable)
                    ->cascadeOnDelete();
            });
        }
    }
};
