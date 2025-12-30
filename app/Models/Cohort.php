<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cohort extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'course_id',
        'name',
        'description',
        'type',
        'match_criteria',
        'is_ai_suggested',
        'suggested_by_ai',
        'max_members',
        'status',
    ];

    protected $casts = [
        'match_criteria' => 'array',
        'is_ai_suggested' => 'boolean',
        'max_members' => 'integer',
    ];

    /**
     * Cohort type constants
     */
    public const TYPE_STUDY = 'study';
    public const TYPE_PROJECT = 'project';
    public const TYPE_SUPPORT = 'support';

    /**
     * Get the course this cohort belongs to.
     */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get all members of this cohort.
     */
    public function members()
    {
        return $this->hasMany(CohortMember::class);
    }

    /**
     * Get active members only.
     */
    public function activeMembers()
    {
        return $this->members()->where('status', 'active');
    }

    /**
     * Get the owner of the cohort.
     */
    public function owner()
    {
        return $this->members()->where('role', 'owner')->first()?->user;
    }

    /**
     * Get pending invitations.
     */
    public function invitations()
    {
        return $this->hasMany(CohortInvitation::class)->where('status', 'pending');
    }

    /**
     * Scope for active cohorts.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for AI-suggested cohorts.
     */
    public function scopeAiSuggested($query)
    {
        return $query->where('is_ai_suggested', true);
    }

    /**
     * Scope by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope by course.
     */
    public function scopeForCourse($query, int $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    /**
     * Check if cohort is full.
     */
    public function isFull(): bool
    {
        return $this->activeMembers()->count() >= $this->max_members;
    }

    /**
     * Get member count.
     */
    public function memberCount(): int
    {
        return $this->activeMembers()->count();
    }

    /**
     * Check if a user is a member.
     */
    public function hasMember(int $userId): bool
    {
        return $this->members()->where('user_id', $userId)->exists();
    }

    /**
     * Check if a user is the owner.
     */
    public function isOwner(int $userId): bool
    {
        return $this->members()->where('user_id', $userId)->where('role', 'owner')->exists();
    }

    /**
     * Add a member to the cohort.
     */
    public function addMember(User $user, string $role = 'member'): CohortMember
    {
        return CohortMember::create([
            'cohort_id' => $this->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);
    }

    /**
     * Remove a member from the cohort.
     */
    public function removeMember(User $user): bool
    {
        return $this->members()
            ->where('user_id', $user->id)
            ->update([
                'status' => 'left',
                'left_at' => now(),
            ]);
    }

    /**
     * Get members as User objects.
     */
    public function getMemberUsersAttribute()
    {
        return User::whereIn('id', $this->activeMembers()->pluck('user_id'))->get();
    }
}
