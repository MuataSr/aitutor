<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Content extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'parent_id',
        'title',
        'slug',
        'type',
        'content',
        'order',
        'settings',
        'duration_minutes',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($content) {
            if (empty($content->slug)) {
                $content->slug = Str::slug($content->title) . '-' . Str::random(4);
            }

            if ($content->type === 'lesson' && empty($content->duration_minutes)) {
                $content->duration_minutes = rand(15, 45);
            }
        });
    }

    /**
     * Get the course this content belongs to.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the parent content (if this is a lesson inside a module).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'parent_id');
    }

    /**
     * Get child content (if this is a module).
     */
    public function children(): HasMany
    {
        return $this->hasMany(Content::class, 'parent_id')->orderBy('order');
    }

    /**
     * Scope for module-type content.
     */
    public function scopeModules($query)
    {
        return $query->where('type', 'module');
    }

    /**
     * Scope for lesson-type content.
     */
    public function scopeLessons($query)
    {
        return $query->where('type', 'lesson');
    }

    /**
     * Get type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'module' => 'Week',
            'lesson' => 'Lesson',
            'page' => 'Page',
            'folder' => 'Folder',
            default => ucfirst($this->type),
        };
    }
}
