
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_team_areas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transport_team_id')
                ->constrained('transport_teams')
                ->restrictOnDelete();

            $table->foreignId('township_id')
                ->constrained('townships')
                ->restrictOnDelete();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['transport_team_id', 'township_id'],
                'transport_team_areas_team_township_unique'
            );

            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_team_areas');
    }
};
