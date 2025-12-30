<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CohortInvitation extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'cohort_id',
        'user_id',
        'suggested_based_on',
        'match_data',
        'ai_confidence',
        'status',
        'created_at',
        'responded_at',
    ];

    protected $casts = [
        'match_data' => 'array',
        'ai_confidence' => 'float',
        'created_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    /**
     * Status constants
     */
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_EXPIRED = 'expired';

    /**
     * Get the cohort.
     */
    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    /**
     * Get the invited user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for pending invitations.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Accept the invitation.
     */
    public function accept(): void
    {
        $this->update([
            'status' => self::STATUS_ACCEPTED,
            'responded_at' => now(),
        ]);

        // Add user to cohort
        $this->cohort->addMember($this->user);
    }

    /**
     * Decline the invitation.
     */
    public function decline(): void
    {
        $this->update([
            'status' => self::STATUS_DECLINED,
            'responded_at' => now(),
        ]);
    }

    /**
     * Check if invitation is from AI suggestion.
     */
    public function isAiSuggested(): bool
    {
        return !empty($this->suggested_based_on);
    }

    /**
     * Get confidence level label.
     */
    public function getConfidenceLabel(): string
    {
        if ($this->ai_confidence >= 80) return 'High Match';
        if ($this->ai_confidence >= 60) return 'Good Match';
        if ($this->ai_confidence >= 40) return 'Fair Match';
        return 'Low Match';
    }
}
