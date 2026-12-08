
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capacity_change_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('procurement_season_id')
                ->constrained('procurement_seasons')
                ->restrictOnDelete();

            $table->decimal('previous_capacity_tons', 12, 2)->nullable();
            $table->decimal('new_capacity_tons', 12, 2);

            $table->foreignId('changed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('reason')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['procurement_season_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_change_history');
    }
};
