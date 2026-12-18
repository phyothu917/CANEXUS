<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sugar_market_prices', function (Blueprint $table) {
            $table->id();

            $table->date('report_date');
            $table->string('product_name', 100);
            $table->decimal('previous_week_price', 14, 2);
            $table->decimal('current_week_price', 14, 2);
            $table->string('unit_label', 100);
            $table->string('market_label', 100);
            $table->string('trend_label', 30)->nullable();
            $table->string('remark', 255)->nullable();

            $table->char('source_identity_hash', 64)->unique(
                'sugar_market_prices_source_identity_unique'
            );

            $table->text('source_url');
            $table->timestamp('fetched_at');

            $table->timestamps();

            $table->index(
                ['report_date', 'market_label'],
                'sugar_market_prices_date_market_index'
            );
            $table->index(
                ['product_name', 'report_date'],
                'sugar_market_prices_product_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugar_market_prices');
    }
};
