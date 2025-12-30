<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlossaryTerm extends Model
{
    /** @use HasFactory<\Database\Factories\GlossaryTermFactory> */
    use HasFactory;

    protected $fillable = [
        'course_id',
        'content_id',
        'term',
        'definition',
        'contextual_usage',
        'difficulty_score',
        'position_index',
    ];

    protected function casts(): array
    {
        return [
            'difficulty_score' => 'integer',
            'position_index' => 'integer',
        ];
    }

    // ==================== RELATIONSHIPS ====================

    /**
     * Get the course this term belongs to.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the content/lesson this term is specific to (nullable).
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    // ==================== SCOPES ====================

    /**
     * Scope for terms belonging to a specific course.
     */
    public function scopeForCourse($query, int $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    /**
     * Scope for terms specific to a content/lesson.
     */
    public function scopeForContent($query, int $contentId)
    {
        return $query->where('content_id', $contentId);
    }

    /**
     * Scope for terms relevant to a course (course-specific + general course terms).
     */
    public function scopeForCourseWithContext($query, int $courseId, ?int $contentId = null)
    {
        return $query->where('course_id', $courseId)
            ->where(function ($q) use ($contentId) {
                $q->whereNull('content_id')
                  ->orWhere('content_id', $contentId);
            });
    }

    /**
     * Scope to order by difficulty (hardest first).
     */
    public function scopeByDifficulty($query, string $direction = 'desc')
    {
        return $query->orderBy('difficulty_score', $direction);
    }

    /**
     * Scope to order by position index.
     */
    public function scopeByPosition($query)
    {
        return $query->orderBy('position_index', 'asc');
    }

    /**
     * Scope to find terms matching a search string.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where('term', 'LIKE', "%{$search}%")
                     ->orWhere('definition', 'LIKE', "%{$search}%");
    }
}
