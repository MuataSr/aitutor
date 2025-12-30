<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'avatar' => 'string',
        ];
    }

    // ==================== ENROLLMENT ROLES ====================

    // Role constants (mirrors ATutor)
    public const ROLE_STUDENT = 'student';
    public const ROLE_INSTRUCTOR = 'instructor';
    public const ROLE_ASSISTANT = 'assistant';

    /**
     * Check if user is enrolled in a course.
     */
    public function isEnrolled(int $courseId): bool
    {
        return $this->courses()->where('courses.id', $courseId)->exists();
    }

    /**
     * Check if user is an instructor for a course.
     */
    public function isInstructorFor(int $courseId): bool
    {
        return $this->teachingCourses()->where('courses.id', $courseId)->exists();
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin(): bool
    {
        return \App\Models\Admin::where('login', $this->email)->exists();
    }

    /**
     * Get user's enrollment role for a course.
     */
    public function getCourseRole(int $courseId): ?string
    {
        $enrollment = $this->enrollments()->where('course_id', $courseId)->first();
        return $enrollment?->role;
    }

    /**
     * Get user's enrollments.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    // ==================== GRADEBOOK RELATIONSHIPS ====================

    /**
     * Get the student's lesson completions.
     */
    public function lessonCompletions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    /**
     * Get the student's gradebook snapshots.
     */
    public function gradebookSnapshots(): HasMany
    {
        return $this->hasMany(GradebookSnapshot::class);
    }

    /**
     * Get the student's risk predictions.
     */
    public function riskPredictions(): HasMany
    {
        return $this->hasMany(RiskPrediction::class);
    }

    /**
     * Get interventions for this student.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(InterventionRecommendation::class, 'user_id');
    }

    /**
     * Get the student's assessment attempts.
     */
    public function assessmentAttempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    /**
     * Get courses the user is enrolled in.
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollment')
            ->withPivot(['role', 'approved', 'privileges'])
            ->wherePivot('approved', 'y');
    }

    /**
     * Get courses the user is teaching.
     */
    public function teachingCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollment')
            ->withPivot(['role', 'approved', 'privileges'])
            ->wherePivot('role', 'instructor');
    }

    /**
     * Calculate the user's overall grade for a course.
     */
    public function getCourseGrade(int $courseId): ?float
    {
        $attempts = $this->assessmentAttempts()
            ->whereHas('assessment', function ($query) use ($courseId) {
                $query->where('course_id', $courseId);
            })
            ->whereNotNull('score')
            ->orderBy('completed_at', 'desc')
            ->get();

        if ($attempts->isEmpty()) {
            return null;
        }

        // Weighted average by recency (more recent = more weight)
        $totalWeight = 0;
        $weightedSum = 0;

        foreach ($attempts as $index => $attempt) {
            $weight = 1 / (1 + $index * 0.1); // Decay weight for older attempts
            $totalWeight += $weight;
            $weightedSum += $attempt->score * $weight;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    /**
     * Check if user is at risk in a specific course.
     */
    public function isAtRisk(int $courseId): bool
    {
        $latestPrediction = $this->riskPredictions()
            ->where('course_id', $courseId)
            ->latest('generated_at')
            ->first();

        return $latestPrediction && $latestPrediction->risk_score >= 50;
    }
}
