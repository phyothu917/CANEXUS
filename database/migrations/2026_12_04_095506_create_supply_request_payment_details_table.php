<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supply_request_payment_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supply_request_id')
                ->unique()
                ->constrained('supply_requests')
                ->cascadeOnDelete();

            // cash, mobile_wallet, bank_transfer
            $table->string('method_type');

            // KBZPay, WavePay, KBZ Bank, etc.
            $table->string('provider_name')->nullable();

            $table->string('account_holder_name')->nullable();

            // Encrypted by Laravel before storage
            $table->text('account_number')->nullable();

            $table->text('additional_information')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_request_payment_details');
    }
};
