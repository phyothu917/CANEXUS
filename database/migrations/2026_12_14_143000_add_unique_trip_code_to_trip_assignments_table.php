<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('trip_assignments', 'trip_code')) {
            Schema::table('trip_assignments', function (Blueprint $table) {
                $table->string('trip_code', 30)->nullable()->after('trip_number');
            });
        }

        $trips = DB::table('trip_assignments')
            ->orderBy('id')
            ->get(['id', 'scheduled_at', 'created_at']);

        foreach ($trips as $index => $trip) {
            $existingCode = DB::table('trip_assignments')
                ->where('id', $trip->id)
                ->value('trip_code');

            $date = $trip->scheduled_at
                ? substr((string) $trip->scheduled_at, 0, 10)
                : ($trip->created_at ? substr((string) $trip->created_at, 0, 10) : now()->format('Y-m-d'));

            DB::table('trip_assignments')
                ->where('id', $trip->id)
                ->update([
                    'trip_code' => $existingCode ?: 'TRIP-' . str_replace('-', '', $date) . '-' . str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    'trip_number' => $index + 1,
                ]);
        }

        Schema::table('trip_assignments', function (Blueprint $table) {
            $table->unsignedInteger('trip_number')->nullable(false)->change();
            $table->string('trip_code', 30)->nullable(false)->change();
        });

        $tripCodeIndex = DB::select("SHOW INDEX FROM trip_assignments WHERE Key_name = 'trip_assignments_trip_code_unique'");
        if (count($tripCodeIndex) === 0) {
            DB::statement('ALTER TABLE trip_assignments ADD UNIQUE INDEX trip_assignments_trip_code_unique (trip_code)');
        }

        $tripNumberIndex = DB::select("SHOW INDEX FROM trip_assignments WHERE Key_name = 'trip_assignments_trip_number_unique'");
        if (count($tripNumberIndex) === 0) {
            DB::statement('ALTER TABLE trip_assignments ADD UNIQUE INDEX trip_assignments_trip_number_unique (trip_number)');
        }
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE trip_assignments DROP INDEX trip_assignments_trip_number_unique');
        DB::statement('ALTER TABLE trip_assignments DROP INDEX trip_assignments_trip_code_unique');

        Schema::table('trip_assignments', function (Blueprint $table) {
            $table->dropColumn('trip_code');
        });
    }
};
