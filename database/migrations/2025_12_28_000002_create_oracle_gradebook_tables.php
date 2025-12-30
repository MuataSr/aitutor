<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for The Oracle: AI Gradebook & Predictive Analytics
     *
     * Creates:
     * - lesson_completions: Track lesson progress
     * - gradebook_snapshots: Daily grade aggregations
     * - risk_predictions: AI risk scores
     * - intervention_recommendations: AI action items
     */
    public function up(): void
    {
        // 1. Lesson Completions - Track which lessons each student has completed
        Schema::create('lesson_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('content_id')->constrained()->onDelete('cascade');
            $table->timestamp('completed_at')->useCurrent();
            $table->unsignedInteger('time_spent_minutes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'content_id'], 'unique_user_content_completion');
            $table->index('user_id', 'idx_lesson_user');
            $table->index('content_id', 'idx_lesson_content');
            $table->index('completed_at', 'idx_lesson_completed_at');
        });

        // 2. Gradebook Snapshots - Daily aggregated grades for trend analysis
        Schema::create('gradebook_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->date('date')->useCurrent();
            $table->decimal('average_score', 5, 2)->nullable(); // 0-100
            $table->unsignedInteger('completed_lessons')->default(0);
            $table->unsignedInteger('attempts_count')->default(0);
            $table->enum('trend_direction', ['improving', 'stable', 'declining'])->default('stable');
            $table->json('grade_breakdown')->nullable(); // Per-assessment scores
            $table->timestamps();

            $table->unique(['user_id', 'course_id', 'date'], 'unique_daily_snapshot');
            $table->index(['course_id', 'date'], 'idx_snapshot_course_date');
            $table->index('trend_direction', 'idx_snapshot_trend');
        });

        // 3. Risk Predictions - AI-generated risk scores and predictions
        Schema::create('risk_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('risk_score')->default(0); // 0-100, 100 = highest risk
            $table->json('risk_factors')->nullable(); // e.g., ["missed_quiz", "declining_trend"]
            $table->enum('predicted_outcome', ['pass', 'fail', 'uncertain'])->default('uncertain');
            $table->decimal('confidence_level', 3, 2)->default(0.50); // 0.00-1.00
            $table->unsignedInteger('days_until_risk')->nullable(); // Forecast: days until likely fail
            $table->json('analysis_context')->nullable(); // Snapshot of data used for prediction
            $table->timestamp('generated_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'course_id'], 'idx_risk_user_course');
            $table->index('risk_score', 'idx_risk_score');
            $table->index('predicted_outcome', 'idx_risk_outcome');
            $table->index('generated_at', 'idx_risk_generated');
        });

        // 4. Intervention Recommendations - AI-suggested interventions
        Schema::create('intervention_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->foreignId('risk_prediction_id')->nullable()->constrained()->onDelete('set null');
            $table->text('recommendation'); // AI-generated action item
            $table->text('rationale')->nullable(); // Why this intervention
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('category', ['academic', 'engagement', 'attendance', 'wellness', 'general'])->default('general');
            $table->enum('status', ['pending', 'acknowledged', 'in_progress', 'completed', 'dismissed'])->default('pending');
            $table->foreignId('assigned_to')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable(); // Instructor notes
            $table->timestamps();

            $table->index(['course_id', 'status'], 'idx_intervention_course_status');
            $table->index(['user_id', 'course_id'], 'idx_intervention_user_course');
            $table->index('priority', 'idx_intervention_priority');
            $table->index('risk_prediction_id', 'idx_intervention_risk_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intervention_recommendations');
        Schema::dropIfExists('risk_predictions');
        Schema::dropIfExists('gradebook_snapshots');
        Schema::dropIfExists('lesson_completions');
    }
};
