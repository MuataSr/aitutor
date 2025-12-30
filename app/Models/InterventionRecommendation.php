<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterventionRecommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'risk_prediction_id',
        'recommendation',
        'rationale',
        'priority',
        'category',
        'status',
        'assigned_to',
        'acknowledged_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'priority' => 'string',
        'category' => 'string',
        'status' => 'string',
        'acknowledged_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the student this intervention is for.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the course.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the related risk prediction.
     */
    public function riskPrediction(): BelongsTo
    {
        return $this->belongsTo(RiskPrediction::class);
    }

    /**
     * Get the instructor assigned to this intervention.
     */
    public function assignedInstructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get pending interventions for a course.
     */
    public static function getPendingForCourse(int $courseId): array
    {
        return static::where('course_id', $courseId)
            ->where('status', 'pending')
            ->with('user:id,name,email,avatar')
            ->orderByRaw("
                CASE priority
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
            ")
            ->get()
            ->toArray();
    }

    /**
     * Acknowledge this intervention.
     */
    public function acknowledge(int $instructorId = null): self
    {
        $this->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'assigned_to' => $instructorId,
        ]);

        return $this;
    }

    /**
     * Mark this intervention as completed.
     */
    public function complete(string $notes = null): self
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'notes' => $notes ?? $this->notes,
        ]);

        return $this;
    }

    /**
     * Dismiss this intervention.
     */
    public function dismiss(string $notes = null): self
    {
        $this->update([
            'status' => 'dismissed',
            'notes' => $notes ?? $this->notes,
        ]);

        return $this;
    }

    /**
     * Priority colors for UI.
     */
    public static function priorityColors(): array
    {
        return [
            'urgent' => 'red',
            'high' => 'orange',
            'medium' => 'yellow',
            'low' => 'green',
        ];
    }

    /**
     * Status badge styles for UI.
     */
    public static function statusStyles(): array
    {
        return [
            'pending' => 'bg-amber-100 text-amber-800',
            'acknowledged' => 'bg-blue-100 text-blue-800',
            'in_progress' => 'bg-purple-100 text-purple-800',
            'completed' => 'bg-green-100 text-green-800',
            'dismissed' => 'bg-gray-100 text-gray-800',
        ];
    }
}
