
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supply_requests', function (Blueprint $table) {
            $table->id();

            // Unique request reference
            $table->string('request_number')->unique();

            // Request ownership
            $table->foreignId('farmer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->cascadeOnDelete();

            // Farm and requested supply information
            $table->string('farm_location');
            $table->decimal('requested_quantity', 12, 2);
            $table->date('expected_harvest_date');
            $table->text('additional_notes')->nullable();

            // Estimated payment calculation snapshot
            $table->decimal('estimated_distance_km', 10, 2)->nullable();

            $table->decimal('estimated_cane_price_per_ton', 14, 2)
                ->nullable();

            $table->string('estimated_transport_cost_method')->nullable();
            $table->decimal('estimated_transport_rate', 14, 2)->nullable();
            $table->decimal('estimated_transport_cost', 14, 2)->default(0);

            $table->string('estimated_labor_cost_method')->nullable();
            $table->decimal('estimated_labor_rate', 14, 2)->nullable();
            $table->decimal('estimated_labor_cost', 14, 2)->default(0);

            $table->decimal('estimated_other_deductions', 14, 2)->default(0);
            $table->decimal('estimated_gross_amount', 14, 2)->nullable();
            $table->decimal('estimated_net_amount', 14, 2)->nullable();

            // Request review
            $table->string('status')->default('pending');

            $table->text('rejection_reason')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            // Query performance
            $table->index(['farmer_id', 'status']);
            $table->index(['factory_id', 'status']);
            $table->index('expected_harvest_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_requests');
    }
};
