<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Calendar Event Model
 *
 * User calendar events - personal, course assignments, exams, reminders
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $course_id
 * @property string $title
 * @property string|null $description
 * @property \Carbon\Carbon $start_at
 * @property \Carbon\Carbon|null $end_at
 * @property string $event_type
 * @property bool $is_all_day
 * @property string|null $color
 */
class CalendarEvent extends Model
{
    protected $fillable = [
        'user_id',
        'course_id',
        'title',
        'description',
        'start_at',
        'end_at',
        'event_type',
        'is_all_day',
        'color',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_all_day' => 'boolean',
    ];

    // Event types
    public const TYPE_EVENT = 'event';
    public const TYPE_ASSIGNMENT = 'assignment';
    public const TYPE_EXAM = 'exam';
    public const TYPE_REMINDER = 'reminder';

    // ==================== RELATIONSHIPS ====================

    /**
     * Get the owner of the event.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the associated course.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // ==================== SCOPES ====================

    /**
     * Scope for events within a date range.
     */
    public function scopeDateRange($query, $start, $end)
    {
        return $query->whereBetween('start_at', [$start, $end]);
    }

    /**
     * Scope for a specific event type.
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('event_type', $type);
    }

    /**
     * Scope for course-related events.
     */
    public function scopeForCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    // ==================== ACCESSORS ====================

    /**
     * Get CSS class based on event type.
     */
    public function getTypeClassAttribute(): string
    {
        return match ($this->event_type) {
            self::TYPE_ASSIGNMENT => 'bg-amber-500',
            self::TYPE_EXAM => 'bg-rose-500',
            self::TYPE_REMINDER => 'bg-cyan-500',
            default => 'bg-primary',
        };
    }
}
