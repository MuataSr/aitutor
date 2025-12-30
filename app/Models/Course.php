<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'user_id',
        'start_date',
        'status',
        'settings',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'settings' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($course) {
            if (empty($course->slug)) {
                $course->slug = Str::slug($course->title) . '-' . Str::random(6);
            }
        });
    }

    /**
     * Get all content (modules and lessons) for this course.
     */
    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    /**
     * Get only the top-level modules (weeks).
     */
    public function modules(): HasMany
    {
        return $this->hasMany(Content::class)->where('type', 'module')->orderBy('order');
    }

    /**
     * Get the user who created the course.
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Get the total number of lessons.
     */
    public function getLessonCountAttribute(): int
    {
        return $this->contents()->where('type', 'lesson')->count();
    }

    /**
     * Get the total estimated duration in hours.
     */
    public function getDurationHoursAttribute(): int
    {
        $hours = $this->contents()
            ->where('type', 'lesson')
            ->sum('duration_minutes');

        return (int) ceil($hours / 60);
    }

    /**
     * Get all glossary terms for this course.
     */
    public function glossaryTerms(): HasMany
    {
        return $this->hasMany(GlossaryTerm::class)->orderBy('term');
    }

    /**
     * Get the count of glossary terms.
     */
    public function getGlossaryTermCountAttribute(): int
    {
        return $this->glossaryTerms()->count();
    }

    /**
     * Get all tests/quizzes for this course.
     */
    public function tests(): HasMany
    {
        return $this->hasMany(Test::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get question categories for this course.
     */
    public function questionCategories(): HasMany
    {
        return $this->hasMany(QuestionCategory::class)->orderBy('name');
    }

    /**
     * Get the count of tests.
     */
    public function getTestCountAttribute(): int
    {
        return $this->tests()->count();
    }

    // ==================== GRADEBOOK RELATIONSHIPS ====================

    /**
     * Get all assessments for this course.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /**
     * Get all gradebook snapshots for students in this course.
     */
    public function gradebookSnapshots(): HasMany
    {
        return $this->hasMany(GradebookSnapshot::class);
    }

    /**
     * Get all risk predictions for students in this course.
     */
    public function riskPredictions(): HasMany
    {
        return $this->hasMany(RiskPrediction::class);
    }

    /**
     * Get interventions for students in this course.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(InterventionRecommendation::class);
    }

    /**
     * Get all enrolled students in this course.
     */
    public function enrolledUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollment')
            ->withPivot(['role', 'approved', 'privileges'])
            ->wherePivot('approved', 'y');
    }

    /**
     * Get the count of enrolled students.
     */
    public function getStudentCountAttribute(): int
    {
        return $this->enrolledUsers()
            ->wherePivot('role', 'student')
            ->count();
    }

    /**
     * Get all students at risk in this course.
     */
    public function getAtRiskStudentsAttribute(): array
    {
        return RiskPrediction::getAtRiskStudents($this->id);
    }

    /**
     * Get pending interventions count.
     */
    public function getPendingInterventionsCountAttribute(): int
    {
        return $this->interventions()
            ->where('status', 'pending')
            ->count();
    }

    /**
     * Get all enrollments for this course.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }
}
