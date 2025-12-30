<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'course_cats' table
     * - Hierarchical category structure (adjacency list pattern)
     */
    public function up(): void
    {
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->unsignedBigInteger('parent_id')->nullable(); // Self-referential for hierarchy
            $table->string('theme', 30)->default('');
            $table->timestamps();

            // Self-referential foreign key for hierarchy
            $table->foreign('parent_id')
                  ->references('id')
                  ->on('course_categories')
                  ->onDelete('set null');

            $table->index('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_categories');
    }
};
