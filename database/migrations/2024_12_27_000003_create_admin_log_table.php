<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Refactored from ATutor's 'admin_log' table
     * - Audit trail for admin operations
     */
    public function up(): void
    {
        Schema::create('admin_log', function (Blueprint $table) {
            $table->id();
            $table->string('login', 30);
            $table->string('operation', 20);
            $table->string('table_name', 30); // Renamed from 'table' (reserved word)
            $table->tinyInteger('num_affected')->default(0);
            $table->text('details')->nullable();
            $table->timestamps();

            // Foreign key to admins
            $table->foreign('login')
                  ->references('login')
                  ->on('admins')
                  ->onDelete('cascade');

            // Index for queries
            $table->index('login');
            $table->index('operation');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_log');
    }
};
