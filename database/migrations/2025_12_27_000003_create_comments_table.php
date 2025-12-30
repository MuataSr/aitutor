<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('content_id')->constrained()->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('comments')->onDelete('cascade');

            // The comment body
            $table->text('body');

            // Text anchor - the exact text selected from the lesson
            $table->text('highlighted_text')->nullable();

            // Character range for precise highlighting
            $table->unsignedInteger('range_start')->nullable();
            $table->unsignedInteger('range_end')->nullable();

            // AI comment flag (for future Socratic AI Bot)
            $table->boolean('is_ai')->default(false);

            $table->timestamps();
        });

        // Index for faster queries on content
        Schema::table('comments', function (Blueprint $table) {
            $table->index(['content_id', 'created_at']);
            $table->index(['parent_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
