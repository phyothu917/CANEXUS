
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_payables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_record_id')
                ->unique()
                ->constrained('delivery_records')
                ->restrictOnDelete();

            $table->foreignId('factory_cane_price_id')
                ->constrained('factory_cane_prices')
                ->restrictOnDelete();

            $table->decimal('cane_price_per_ton', 12, 2);

            $table->decimal('gross_amount', 14, 2);

            $table->decimal('total_deductions', 14, 2)
                ->default(0);

            $table->decimal('net_payable', 14, 2);

            $table->char('currency', 3)->default('MMK');

            $table->dateTime('calculated_at');

            $table->foreignId('calculated_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_payables');
    }
};
