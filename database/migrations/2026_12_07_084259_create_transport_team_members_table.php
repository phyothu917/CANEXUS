
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_team_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transport_team_id')
                ->constrained('transport_teams')
                ->restrictOnDelete();

            $table->foreignId('factory_membership_id')
                ->constrained('factory_memberships')
                ->restrictOnDelete();

            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('vehicles')
                ->restrictOnDelete();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                'factory_membership_id',
                'transport_team_members_membership_unique'
            );

            $table->unique(
                'vehicle_id',
                'transport_team_members_vehicle_unique'
            );

            $table->index('transport_team_id');
            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_team_members');
    }
};
