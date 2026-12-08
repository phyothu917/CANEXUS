
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('trip_assignment_id')
                ->constrained('trip_assignments')
                ->restrictOnDelete();

            $table->foreignId('previous_status_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('new_status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reason')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['trip_assignment_id', 'created_at'],
                'trip_status_history_trip_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_status_history');
    }
};
