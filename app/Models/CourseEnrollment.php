<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseEnrollment extends Model
{
    use HasFactory;

    protected $table = 'course_enrollment';

    // Composite primary key - no single id column
    protected $primaryKey = null;
    protected $keyType = 'array';
    public $incrementing = false;

    protected $fillable = [
        'course_id',
        'user_id',
        'role',
        'approved',
        'privileges',
        'last_cid',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved' => 'string',
            'privileges' => 'integer',
            'last_cid' => 'integer',
        ];
    }

    /**
     * Get the course.
     */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
