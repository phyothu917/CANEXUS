
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_join_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('factory_id')
                ->constrained('factories')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('requested_role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->string('status')->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(
                ['user_id', 'status'],
                'factory_join_requests_user_status_index'
            );

            $table->index(
                ['factory_id', 'status'],
                'factory_join_requests_factory_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_join_requests');
    }
};
