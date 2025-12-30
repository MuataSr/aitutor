<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glossary_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->foreignId('content_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('term', 255);
            $table->text('definition');
            $table->text('contextual_usage')->nullable();
            $table->unsignedTinyInteger('difficulty_score')->default(5);
            $table->unsignedInteger('position_index')->nullable();
            $table->timestamps();

            // Indexes for efficient lookups
            $table->index(['course_id', 'term']);
            $table->index(['content_id', 'term']);
            $table->index('difficulty_score');

            // Prevent duplicate terms per content
            $table->unique(['content_id', 'term'], 'unique_content_term');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('glossary_terms');
    }
};
