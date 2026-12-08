
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_record_id')
                ->unique()
                ->constrained('delivery_records')
                ->restrictOnDelete();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->restrictOnDelete();

            $table->decimal('quantity_tons', 12, 2);

            $table->foreignId('transaction_type_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('transaction_date');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['factory_id', 'transaction_date'],
                'stock_transactions_factory_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
