
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_post_tags', function (Blueprint $table) {
            $table->id();

            $table->foreignId('knowledge_post_id')
                ->constrained('knowledge_posts')
                ->cascadeOnDelete();

            $table->foreignId('knowledge_tag_id')
                ->constrained('knowledge_tags')
                ->cascadeOnDelete();

            $table->timestamps();

            // Prevent assigning the same tag to a post more than once
            $table->unique(
                ['knowledge_post_id', 'knowledge_tag_id'],
                'knowledge_post_tags_post_tag_unique'
            );

            // Support finding posts by tag
            $table->index(
                'knowledge_tag_id',
                'knowledge_post_tags_tag_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_post_tags');
    }
};
