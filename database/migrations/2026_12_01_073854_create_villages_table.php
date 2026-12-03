
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('township_id')
                ->constrained('townships')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('name_local')->nullable();
            $table->string('slug')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();

            $table->unique(
                ['township_id', 'name'],
                'villages_township_id_name_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
    }
};
