<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create the phone column if it does not exist.
        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone', 20)->nullable()->after('email');
            });
        }

        // IMPORTANT: Make the column nullable FIRST.
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->change();
        });

        // Convert existing empty values to NULL.
        DB::table('users')
            ->where('phone', '')
            ->update(['phone' => null]);

        // Add unique index if it does not exist.
        $indexes = Schema::getIndexes('users');

        $hasPhoneUniqueIndex = collect($indexes)->contains(
            fn($index) =>
            $index['columns'] === ['phone'] && $index['unique']
        );

        if (! $hasPhoneUniqueIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('phone');
            });
        }
    }

    public function down(): void
    {
        $indexes = Schema::getIndexes('users');

        $hasPhoneUniqueIndex = collect($indexes)->contains(
            fn($index) =>
            $index['columns'] === ['phone'] && $index['unique']
        );

        if ($hasPhoneUniqueIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['phone']);
            });
        }

        if (Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }
    }
};
