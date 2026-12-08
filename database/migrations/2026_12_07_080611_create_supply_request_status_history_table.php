
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supply_request_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supply_request_id')
                ->constrained('supply_requests')
                ->cascadeOnDelete();

            $table->string('previous_status', 50)->nullable();
            $table->string('new_status', 50);

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reason')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['supply_request_id', 'created_at'],
                'supply_request_history_request_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_request_status_history');
    }
};
