
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->restrictOnDelete();

            $table->foreignId('farmer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('payment_method_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('payment_status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            // Preserve the method label used at transaction time.
            $table->string('payment_method_snapshot', 100);

            $table->decimal('amount', 14, 2);

            $table->char('currency', 3)->default('MMK');

            $table->string('transaction_reference', 150)->nullable();

            $table->dateTime('paid_at')->nullable();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Historical snapshot of the farmer's payment destination.
            $table->string('provider_name', 100)->nullable();
            $table->string('account_holder_name', 150)->nullable();
            $table->text('account_number')->nullable();
            $table->text('destination_information')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['factory_id', 'farmer_id', 'paid_at'],
                'payments_factory_farmer_paid_at_index'
            );

            $table->index(
                ['payment_status_id', 'paid_at'],
                'payments_status_paid_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
