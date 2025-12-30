<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cohorts table - study groups
        Schema::create('cohorts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('type', 50)->default('study'); // study, project, support
            $table->json('match_criteria')->nullable(); // AI criteria used for matching
            $table->boolean('is_ai_suggested')->default(false);
            $table->uuid('suggested_by_ai')->nullable(); // Reference to AI suggestion
            $table->unsignedInteger('max_members')->default(6);
            $table->enum('status', ['active', 'archived', 'disbanded'])->default('active');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['course_id', 'status']);
            $table->index(['course_id', 'type']);
            $table->index('is_ai_suggested');
        });

        // Cohort members table
        Schema::create('cohort_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('cohort_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('role', ['member', 'owner', 'moderator'])->default('member');
            $table->enum('status', ['active', 'inactive', 'left'])->default('active');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();

            $table->unique(['cohort_id', 'user_id'], 'unique_cohort_member');
            $table->index(['user_id', 'status']);
        });

        // Cohort invitations table - AI-suggested matches pending acceptance
        Schema::create('cohort_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('cohort_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('suggested_based_on')->nullable(); // AI reasoning
            $json = $table->json('match_data')->nullable(); // Full match analysis
            $table->float('ai_confidence')->nullable(); // 0-100 confidence score
            $table->enum('status', ['pending', 'accepted', 'declined', 'expired'])->default('pending');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();

            $table->index(['user_id', 'status']);
            $table->index(['cohort_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cohort_invitations');
        Schema::dropIfExists('cohort_members');
        Schema::dropIfExists('cohorts');
    }
};
