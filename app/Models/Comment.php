<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content_id',
        'parent_id',
        'body',
        'highlighted_text',
        'range_start',
        'range_end',
        'is_ai',
    ];

    protected $casts = [
        'is_ai' => 'boolean',
        'range_start' => 'integer',
        'range_end' => 'integer',
    ];

    /**
     * Get the user who wrote this comment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the content/lesson this comment belongs to.
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /**
     * Get parent comment (for threaded replies).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * Get replies to this comment.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->orderBy('created_at');
    }

    /**
     * Get all replies (recursive).
     */
    public function allReplies(): HasMany
    {
        return $this->replies()->with('user', 'allReplies');
    }

    /**
     * Scope for AI-generated comments.
     */
    public function scopeAi($query)
    {
        return $query->where('is_ai', true);
    }

    /**
     * Scope for human comments.
     */
    public function scopeHuman($query)
    {
        return $query->where('is_ai', false);
    }

    /**
     * Scope for top-level comments (no parent).
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Check if this comment has a text anchor.
     */
    public function hasAnchor(): bool
    {
        return !empty($this->highlighted_text);
    }

    /**
     * Get excerpt of the highlighted text.
     */
    public function getHighlightExcerptAttribute(): string
    {
        if (!$this->highlighted_text) {
            return '';
        }

        return \Illuminate\Support\Str::limit($this->highlighted_text, 100);
    }
}
