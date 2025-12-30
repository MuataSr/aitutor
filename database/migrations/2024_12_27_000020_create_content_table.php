<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'content' table
     * - Uses adjacency list pattern for hierarchical content
     * - Added proper foreign key references
     */
    public function up(): void
    {
        Schema::create('content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('parent_id')->nullable(); // Adjacency list for hierarchy
            $table->unsignedInteger('ordering')->default(0);
            $table->timestamp('last_modified')->useCurrent();
            $table->unsignedTinyInteger('revision')->default(0);
            $table->unsignedTinyInteger('formatting')->default(0);
            $table->dateTime('release_date');
            $table->text('keywords')->nullable();
            $table->text('content_path')->nullable();
            $table->string('title', 255);
            $table->longText('text'); // Changed to longText for content
            $table->text('head')->nullable();
            $table->boolean('use_customized_head')->default(false);
            $table->text('test_message')->nullable();
            $table->boolean('allow_test_export')->default(false);
            $table->unsignedTinyInteger('content_type')->default(0); // 0=page, 1=file, etc.
            $table->timestamps();

            // Foreign keys
            $table->foreign('course_id')
                  ->references('id')
                  ->on('courses')
                  ->onDelete('cascade');

            $table->foreign('parent_id')
                  ->references('id')
                  ->on('content')
                  ->onDelete('cascade');

            // Indexes
            $table->index('course_id');
            $table->index('parent_id');
            $table->index('ordering');
            $table->index('release_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content');
    }
};
