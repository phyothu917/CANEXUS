
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_seasons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->restrictOnDelete();

            $table->date('starting_date');
            $table->date('ending_date');

            $table->timestamps();

            $table->index(['factory_id', 'starting_date', 'ending_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_seasons');
    }
};
