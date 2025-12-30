<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonCompletion extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content_id',
        'completed_at',
        'time_spent_minutes',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user who completed the lesson.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the lesson content.
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /**
     * Check if a user has completed a specific lesson.
     */
    public static function isCompleted(int $userId, int $contentId): bool
    {
        return static::where('user_id', $userId)
            ->where('content_id', $contentId)
            ->exists();
    }

    /**
     * Mark a lesson as completed.
     */
    public static function markComplete(int $userId, int $contentId, int $timeSpentMinutes = null): self
    {
        return static::updateOrCreate(
            ['user_id' => $userId, 'content_id' => $contentId],
            [
                'completed_at' => now(),
                'time_spent_minutes' => $timeSpentMinutes,
            ]
        );
    }

    /**
     * Get completion percentage for a course.
     */
    public static function getCourseCompletionPercentage(int $userId, int $courseId): float
    {
        $totalLessons = Content::where('course_id', $courseId)
            ->where('type', 'lesson')
            ->count();

        if ($totalLessons === 0) {
            return 0;
        }

        $completedCount = static::where('user_id', $userId)
            ->whereIn('content_id', function ($query) use ($courseId) {
                $query->select('id')
                    ->from('contents')
                    ->where('course_id', $courseId)
                    ->where('type', 'lesson');
            })
            ->distinct()
            ->count('content_id');

        return round(($completedCount / $totalLessons) * 100, 2);
    }
}
