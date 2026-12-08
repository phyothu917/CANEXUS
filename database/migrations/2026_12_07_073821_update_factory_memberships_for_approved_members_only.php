
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factory_memberships', function (Blueprint $table) {
            // Preserve the index required by the factory foreign key.
            $table->index(
                'factory_id',
                'factory_memberships_factory_id_index'
            );

            // Remove the old composite unique constraint.
            $table->dropUnique(
                'factory_memberships_factory_id_user_id_unique'
            );

            // Enforce one factory membership per user.
            $table->unique(
                'user_id',
                'factory_memberships_user_id_unique'
            );

            $table->string('status')
                ->default('active')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('factory_memberships', function (Blueprint $table) {
            $table->dropUnique(
                'factory_memberships_user_id_unique'
            );

            $table->unique(
                ['factory_id', 'user_id'],
                'factory_memberships_factory_id_user_id_unique'
            );

            $table->dropIndex(
                'factory_memberships_factory_id_index'
            );

            $table->string('status')
                ->default('pending')
                ->change();
        });
    }
};
