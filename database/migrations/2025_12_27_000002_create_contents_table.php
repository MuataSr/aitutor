<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('contents')->onDelete('cascade');
            $table->string('title');
            $table->string('slug');
            $table->enum('type', ['module', 'lesson', 'page', 'folder'])->default('page');
            $table->longText('content')->nullable();
            $table->integer('order')->default(0);
            $table->json('settings')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'type']);
            $table->index(['parent_id', 'order']);
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
