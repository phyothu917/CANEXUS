<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_procurement_distances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->cascadeOnDelete();

            $table->foreignId('township_id')
                ->constrained('townships')
                ->cascadeOnDelete();

            $table->decimal('distance_miles', 10, 2);

            $table->boolean('is_active')->default(true);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['factory_id', 'township_id'],
                'factory_township_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_procurement_distances');
    }
};
