
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_payable_costs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_payable_id')
                ->constrained('delivery_payables')
                ->restrictOnDelete();

            $table->foreignId('factory_cost_setting_id')
                ->nullable()
                ->constrained('factory_cost_settings')
                ->restrictOnDelete();

            // Historical snapshots of the cost configuration.
            $table->string('cost_type', 50);
            $table->string('calculation_method', 50)->nullable();

            // The quantity and rate actually used for this deduction.
            $table->decimal('calculation_basis', 14, 4)->nullable();
            $table->string('calculation_unit', 30)->nullable();
            $table->decimal('rate', 14, 2)->nullable();

            // Final deduction amount.
            $table->decimal('amount', 14, 2);

            $table->char('currency', 3)->default('MMK');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['delivery_payable_id', 'cost_type'],
                'delivery_payable_costs_payable_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_payable_costs');
    }
};
