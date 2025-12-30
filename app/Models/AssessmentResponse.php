<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'attempt_id',
        'question_id',
        'student_answer',
        'is_correct',
        'ai_feedback',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    /**
     * Get the attempt this response belongs to.
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class);
    }

    /**
     * Get the question being answered.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class);
    }

    /**
     * Check if this response is correct.
     */
    public function isCorrect(): bool
    {
        return $this->is_correct === true;
    }

    /**
     * Check if this response is incorrect.
     */
    public function isIncorrect(): bool
    {
        return $this->is_correct === false;
    }

    /**
     * Check if this response is awaiting AI grading.
     */
    public function isPendingGrading(): bool
    {
        return $this->is_correct === null;
    }

    /**
     * Mark this response as correct.
     */
    public function markCorrect(string $feedback = null): self
    {
        $this->update([
            'is_correct' => true,
            'ai_feedback' => $feedback,
        ]);

        return $this;
    }

    /**
     * Mark this response as incorrect.
     */
    public function markIncorrect(string $feedback = null): self
    {
        $this->update([
            'is_correct' => false,
            'ai_feedback' => $feedback,
        ]);

        return $this;
    }
}
