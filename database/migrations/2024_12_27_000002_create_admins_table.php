<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'admins' table
     * - Stores system administrators with privilege bitmask
     * - Password field expanded for bcrypt migration
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->string('login', 30)->primary();
            $table->string('password', 255); // Increased from 40 for bcrypt
            $table->string('real_name', 120);
            $table->string('email', 50);
            $table->string('language', 5)->default('en');
            $table->unsignedMediumInteger('privileges')->default(0); // Bitmask for permissions
            $table->timestamp('last_login')->nullable();
            $table->timestamps();

            // Index for lookup
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
