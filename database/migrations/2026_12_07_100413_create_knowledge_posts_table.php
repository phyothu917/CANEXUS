
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_posts', function (Blueprint $table) {
            $table->id();

            // Article information
            $table->string('title', 200);
            $table->string('slug', 255)->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');

            // draft, published, archived
            $table->string('status', 20)->default('draft');

            // Publication date and time
            $table->dateTime('published_at')->nullable();

            $table->timestamps();

            // Support filtering and sorting published content
            $table->index(
                ['status', 'published_at'],
                'knowledge_posts_status_published_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_posts');
    }
};
