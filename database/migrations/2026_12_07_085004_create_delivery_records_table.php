
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('trip_assignment_id')
                ->unique()
                ->constrained('trip_assignments')
                ->restrictOnDelete();

            $table->decimal('gross_weight_tons', 12, 2);

            $table->decimal('tare_weight_tons', 12, 2);

            $table->decimal('net_weight_tons', 12, 2)
                ->storedAs('gross_weight_tons - tare_weight_tons');

            $table->string('weighbridge_ticket_number', 100)->nullable();

            $table->dateTime('weighed_at');

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_records');
    }
};
