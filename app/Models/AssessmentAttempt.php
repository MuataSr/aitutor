<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'assessment_id',
        'score',
        'feedback_summary',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user who made this attempt.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the assessment being attempted.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * Get all responses for this attempt.
     */
    public function responses(): HasMany
    {
        return $this->hasMany(AssessmentResponse::class);
    }

    /**
     * Get correct responses.
     */
    public function correctResponses(): HasMany
    {
        return $this->responses()->where('is_correct', true);
    }

    /**
     * Get incorrect responses (still awaiting grading).
     */
    public function incorrectResponses(): HasMany
    {
        return $this->responses()->where('is_correct', false);
    }

    /**
     * Get responses awaiting AI grading.
     */
    public function pendingResponses(): HasMany
    {
        return $this->responses()->whereNull('is_correct');
    }

    /**
     * Check if the attempt is completed.
     */
    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Calculate and update the score.
     */
    public function calculateScore(): int
    {
        $correctCount = $this->responses()->where('is_correct', true)->count();
        $totalPoints = $this->assessment->total_points;

        if ($totalPoints === 0) {
            return 0;
        }

        // Calculate weighted score
        $score = round(($correctCount / $this->responses()->count()) * 100);

        $this->update(['score' => $score]);

        return $score;
    }

    /**
     * Check if there are any responses pending AI grading.
     */
    public function hasPendingGrading(): bool
    {
        return $this->pendingResponses()->exists();
    }
}
