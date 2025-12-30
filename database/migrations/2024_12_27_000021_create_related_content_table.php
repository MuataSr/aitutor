<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'related_content' table
     * - Many-to-many relationship for content cross-references
     */
    public function up(): void
    {
        Schema::create('related_content', function (Blueprint $table) {
            $table->unsignedBigInteger('content_id');
            $table->unsignedBigInteger('related_content_id');

            // Composite primary key
            $table->primary(['content_id', 'related_content_id']);

            // Foreign keys
            $table->foreign('content_id')
                  ->references('id')
                  ->on('content')
                  ->onDelete('cascade');

            $table->foreign('related_content_id')
                  ->references('id')
                  ->on('content')
                  ->onDelete('cascade');

            // Index for lookups
            $table->index('related_content_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('related_content');
    }
};
