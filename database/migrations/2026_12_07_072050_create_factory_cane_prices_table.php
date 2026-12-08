
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_cane_prices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('procurement_season_id')
                ->constrained('procurement_seasons')
                ->restrictOnDelete();

            $table->decimal('price_per_ton', 12, 2);

            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['procurement_season_id', 'effective_from'],
                'factory_cane_prices_season_effective_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_cane_prices');
    }
};
