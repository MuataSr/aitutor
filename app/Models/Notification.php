<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'type',
        'user_id',
        'title',
        'message',
        'link',
        'metadata',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'metadata' => 'array',
        'read_at' => 'datetime',
    ];

    /**
     * Notification type constants
     */
    public const TYPE_GRADE_POSTED = 'grade_posted';
    public const TYPE_FEEDBACK_RECEIVED = 'feedback_received';
    public const TYPE_COURSE_ENROLLED = 'course_enrolled';
    public const TYPE_CONTENT_UPDATED = 'content_updated';
    public const TYPE_DEADLINE_REMINDER = 'deadline_reminder';
    public const TYPE_RISK_ALERT = 'risk_alert';
    public const TYPE_INTERVENTION = 'intervention';
    public const TYPE_SYSTEM = 'system';

    /**
     * Priority levels for email routing
     */
    public const PRIORITY_HIGH = 'high';   // Always email
    public const PRIORITY_MEDIUM = 'medium'; // Email if unread > 24h
    public const PRIORITY_LOW = 'low';     // In-app only

    /**
     * Get the user that owns the notification.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope for read notifications.
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope for a specific type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for high priority notifications.
     */
    public function scopeHighPriority($query)
    {
        return $query->whereIn('type', [
            self::TYPE_GRADE_POSTED,
            self::TYPE_RISK_ALERT,
            self::TYPE_INTERVENTION,
        ]);
    }

    /**
     * Scope ordered by creation date (newest first).
     */
    public function scopeNewest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Mark this notification as read.
     */
    public function markAsRead(): void
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Check if notification should trigger an email.
     */
    public function shouldEmail(): bool
    {
        return in_array($this->type, [
            self::TYPE_GRADE_POSTED,
            self::TYPE_RISK_ALERT,
            self::TYPE_INTERVENTION,
        ]);
    }

    /**
     * Get the priority level for this notification type.
     */
    public function getPriority(): string
    {
        return match ($this->type) {
            self::TYPE_GRADE_POSTED,
            self::TYPE_RISK_ALERT,
            self::TYPE_INTERVENTION => self::PRIORITY_HIGH,

            self::TYPE_FEEDBACK_RECEIVED,
            self::TYPE_COURSE_ENROLLED,
            self::TYPE_DEADLINE_REMINDER => self::PRIORITY_MEDIUM,

            self::TYPE_CONTENT_UPDATED,
            self::TYPE_SYSTEM => self::PRIORITY_LOW,

            default => self::PRIORITY_LOW,
        };
    }

    /**
     * Get icon class based on notification type.
     */
    public function getIconClass(): string
    {
        return match ($this->type) {
            self::TYPE_GRADE_POSTED => 'text-green-600 bg-green-100',
            self::TYPE_FEEDBACK_RECEIVED => 'text-blue-600 bg-blue-100',
            self::TYPE_COURSE_ENROLLED => 'text-violet-600 bg-violet-100',
            self::TYPE_CONTENT_UPDATED => 'text-amber-600 bg-amber-100',
            self::TYPE_DEADLINE_REMINDER => 'text-red-600 bg-red-100',
            self::TYPE_RISK_ALERT,
            self::TYPE_INTERVENTION => 'text-red-600 bg-red-100',
            self::TYPE_SYSTEM => 'text-stone-600 bg-stone-100',
            default => 'text-stone-600 bg-stone-100',
        };
    }

    /**
     * Get SVG icon based on notification type.
     */
    public function getIconPath(): string
    {
        return match ($this->type) {
            self::TYPE_GRADE_POSTED => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
            self::TYPE_FEEDBACK_RECEIVED => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
            self::TYPE_COURSE_ENROLLED => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
            self::TYPE_CONTENT_UPDATED => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
            self::TYPE_DEADLINE_REMINDER => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            self::TYPE_RISK_ALERT,
            self::TYPE_INTERVENTION => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
            self::TYPE_SYSTEM => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            default => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        };
    }
}
