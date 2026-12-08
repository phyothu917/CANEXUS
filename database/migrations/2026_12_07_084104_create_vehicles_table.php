
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->restrictOnDelete();

            $table->string('registration_number', 50);

            $table->string('vehicle_type', 100)->nullable();

            $table->decimal('capacity_tons', 12, 2);

            $table->text('description')->nullable();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['factory_id', 'registration_number'],
                'vehicles_factory_registration_unique'
            );

            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
