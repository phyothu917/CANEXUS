
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_teams', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->restrictOnDelete();

            $table->string('name', 150);

            $table->text('description')->nullable();

            $table->foreignId('leader_membership_id')
                ->constrained('factory_memberships')
                ->restrictOnDelete();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['factory_id', 'name'],
                'transport_teams_factory_name_unique'
            );

            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_teams');
    }
};
