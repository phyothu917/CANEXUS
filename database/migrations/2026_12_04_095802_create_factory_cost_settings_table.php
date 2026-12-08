
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_cost_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // cane_price, transport, labor
            $table->string('cost_type');

            // per_ton, per_km, per_ton_km, per_trip
            $table->string('calculation_method')->nullable();

            // Price or cost rate in MMK
            $table->decimal('rate', 14, 2);

            $table->string('currency', 3)->default('MMK');

            // Period during which this rate applies
            $table->date('effective_from');
            $table->date('effective_until')->nullable();

            $table->boolean('is_active')->default(true);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['factory_id', 'cost_type', 'is_active', 'effective_from'],
                'factory_cost_settings_lookup_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_cost_settings');
    }
};
