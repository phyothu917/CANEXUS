
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')
                ->constrained('payments')
                ->restrictOnDelete();

            $table->foreignId('delivery_payable_id')
                ->constrained('delivery_payables')
                ->restrictOnDelete();

            $table->decimal('allocated_amount', 14, 2);

            $table->timestamps();

            // Prevent duplicate allocation rows for the same payment/payable pair.
            $table->unique(
                ['payment_id', 'delivery_payable_id'],
                'payment_allocations_payment_payable_unique'
            );

            $table->index(
                'delivery_payable_id',
                'payment_allocations_payable_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
