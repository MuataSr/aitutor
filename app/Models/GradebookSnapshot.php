<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradebookSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'date',
        'average_score',
        'completed_lessons',
        'attempts_count',
        'trend_direction',
        'grade_breakdown',
    ];

    protected $casts = [
        'date' => 'date',
        'average_score' => 'decimal:2',
        'grade_breakdown' => 'array',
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
     * Get today's snapshot for a student in a course.
     */
    public static function getTodaySnapshot(int $userId, int $courseId): ?self
    {
        return static::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->whereDate('date', today())
            ->first();
    }

    /**
     * Get trend data for the last N days.
     */
    public static function getTrend(int $userId, int $courseId, int $days = 30): array
    {
        return static::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->whereDate('date', '>=', now()->subDays($days))
            ->orderBy('date')
            ->get(['date', 'average_score', 'trend_direction', 'completed_lessons'])
            ->toArray();
    }

    /**
     * Calculate trend direction based on scores.
     */
    public static function calculateTrend(array $scores): string
    {
        if (count($scores) < 3) {
            return 'stable';
        }

        $recent = array_slice($scores, -5);
        $older = array_slice($scores, -10, 5);

        if (empty($older) || empty($recent)) {
            return 'stable';
        }

        $recentAvg = array_sum($recent) / count($recent);
        $olderAvg = array_sum($older) / count($older);

        $diff = $recentAvg - $olderAvg;

        if ($diff > 5) {
            return 'improving';
        } elseif ($diff < -5) {
            return 'declining';
        }

        return 'stable';
    }
}
