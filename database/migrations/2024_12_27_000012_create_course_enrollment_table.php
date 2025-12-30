<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'course_enrollment' table
     * - Many-to-many relationship between users and courses
     * - Added timestamps for Laravel conventions
     */
    public function up(): void
    {
        Schema::create('course_enrollment', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->enum('approved', ['y', 'n', 'a'])->default('n'); // Yes, No, Awaiting
            $table->unsignedInteger('privileges')->default(0);
            $table->string('role', 35)->default(''); // Student, Instructor, etc.
            $table->unsignedBigInteger('last_cid')->default(0); // Last content accessed
            $table->timestamps();

            // Composite primary key (Laravel doesn't support this natively, so we use unique)
            $table->primary(['user_id', 'course_id']);

            // Foreign keys
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');

            $table->foreign('course_id')
                  ->references('id')
                  ->on('courses')
                  ->onDelete('cascade');

            // Indexes
            $table->index('approved');
            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_enrollment');
    }
};
