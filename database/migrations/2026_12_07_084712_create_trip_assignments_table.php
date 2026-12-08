
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supply_request_id')
                ->constrained('supply_requests')
                ->restrictOnDelete();

            $table->foreignId('transport_team_id')
                ->constrained('transport_teams')
                ->restrictOnDelete();

            $table->foreignId('driver_team_member_id')
                ->nullable()
                ->constrained('transport_team_members')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('vehicles')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('trip_number');

            $table->dateTime('scheduled_at')->nullable();

            $table->decimal('planned_tonnage', 12, 2);

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['supply_request_id', 'trip_number'],
                'trip_assignments_request_trip_number_unique'
            );

            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_assignments');
    }
};
