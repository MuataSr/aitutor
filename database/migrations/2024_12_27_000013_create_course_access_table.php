<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'course_access' table
     * - Course password/access control for protected courses
     */
    public function up(): void
    {
        Schema::create('course_access', function (Blueprint $table) {
            $table->string('password', 8)->primary();
            $table->unsignedBigInteger('course_id')->unique();
            $table->timestamp('expiry_date')->nullable();
            $table->tinyInteger('enabled')->default(1);
            $table->timestamps();

            // Foreign key
            $table->foreign('course_id')
                  ->references('id')
                  ->on('courses')
                  ->onDelete('cascade');

            $table->index('enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_access');
    }
};
