<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Assessments table - The Container
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->onDelete('cascade');

            // Basic info
            $table->string('title');
            $table->text('description')->nullable();

            // Assessment type
            $table->enum('type', ['quiz', 'exam', 'practice'])->default('quiz');

            // Settings stored as JSON (timer, shuffle_questions, passing_score, etc.)
            $table->json('settings')->nullable();

            // The Generation Prompt - stored for regeneration capability
            $table->text('generation_prompt')->nullable();

            // Publishing
            $table->timestamp('published_at')->nullable();

            $table->timestamps();
        });

        // Index for finding assessments by course
        Schema::table('assessments', function (Blueprint $table) {
            $table->index(['course_id', 'type']);
            $table->index(['published_at']);
        });

        // Assessment Questions table - The Content
        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->onDelete('cascade');

            // Question type
            $table->enum('type', ['multiple_choice', 'true_false', 'short_answer'])->default('multiple_choice');

            // Question content
            $table->text('question_text');

            // For multiple choice options (JSON: [{"label": "A", "text": "...", "is_correct": false}, ...])
            $table->json('options')->nullable();

            // The correct answer (text key or ideal short answer for AI grading)
            $table->text('correct_answer');

            // AI-Generated explanation for immediate feedback
            $table->text('explanation')->nullable();

            // Points and ordering
            $table->unsignedInteger('points')->default(1);
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();
        });

        // Index for ordered questions
        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->index(['assessment_id', 'order']);
        });

        // Assessment Attempts table - The Data (one attempt per user per assessment)
        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('assessment_id')->constrained()->onDelete('cascade');

            // Score (calculated from responses)
            $table->unsignedInteger('score')->nullable();

            // AI-generated overall performance feedback
            $table->text('feedback_summary')->nullable();

            // Timing
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
        });

        // Index for user attempts
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->index(['user_id', 'assessment_id']);
            $table->index(['assessment_id', 'created_at']);
        });

        // Assessment Responses table - Individual student answers
        Schema::create('assessment_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->constrained()->onDelete('cascade');

            // Raw student input (preserved for semantic AI grading later)
            $table->text('student_answer');

            // Grading result (null = awaiting AI grading)
            $table->boolean('is_correct')->nullable();

            // AI feedback for this specific response
            $table->text('ai_feedback')->nullable();

            $table->timestamps();
        });

        // Index for responses lookup
        Schema::table('assessment_responses', function (Blueprint $table) {
            $table->index(['attempt_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_responses');
        Schema::dropIfExists('assessment_attempts');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('assessments');
    }
};
