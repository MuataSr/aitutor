<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'risk_score',
        'risk_factors',
        'predicted_outcome',
        'confidence_level',
        'days_until_risk',
        'analysis_context',
        'generated_at',
    ];

    protected $casts = [
        'risk_score' => 'integer',
        'risk_factors' => 'array',
        'confidence_level' => 'decimal:2',
        'days_until_risk' => 'integer',
        'analysis_context' => 'array',
        'generated_at' => 'datetime',
    ];

    /**
     * Get the student.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the course.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get interventions for this prediction.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(InterventionRecommendation::class);
    }

    /**
     * Get the latest risk prediction for a student in a course.
     */
    public static function getLatest(int $userId, int $courseId): ?self
    {
        return static::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->latest('generated_at')
            ->first();
    }

    /**
     * Get all at-risk students for a course (risk_score >= threshold).
     */
    public static function getAtRiskStudents(int $courseId, int $threshold = 50): array
    {
        return static::where('course_id', $courseId)
            ->where('risk_score', '>=', $threshold)
            ->with('user:id,name,email,avatar')
            ->latest('generated_at')
            ->get()
            ->toArray();
    }

    /**
     * Get risk level label.
     */
    public function getRiskLevelAttribute(): string
    {
        if ($this->risk_score >= 80) {
            return 'critical';
        } elseif ($this->risk_score >= 60) {
            return 'high';
        } elseif ($this->risk_score >= 40) {
            return 'medium';
        } elseif ($this->risk_score >= 20) {
            return 'low';
        }

        return 'minimal';
    }

    /**
     * Scope for high risk predictions.
     */
    public function scopeHighRisk($query, int $threshold = 50)
    {
        return $query->where('risk_score', '>=', $threshold);
    }

    /**
     * Scope for recent predictions only.
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('generated_at', '>=', now()->subHours($hours));
    }
}
