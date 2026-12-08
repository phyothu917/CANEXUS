
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_messages', function (Blueprint $table) {
            $table->id();

            // Announcement content
            $table->string('title', 200);
            $table->longText('content');

            // info, success, warning, critical
            $table->string('message_type', 30)->default('info');

            // everyone, registered_users, farmers, factory_users
            $table->string('target_audience', 30)->default('everyone');

            // Optional publication schedule
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            // Administrator can deactivate without deleting
            $table->boolean('is_active')->default(true);

            // Administrator who created the announcement
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Support announcement visibility queries
            $table->index(
                ['is_active', 'starts_at', 'ends_at'],
                'system_messages_visibility_index'
            );

            $table->index('target_audience');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_messages');
    }
};
