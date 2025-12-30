<?php

namespace App\Http\Controllers;

use App\Models\CourseEnrollment;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /**
     * Enroll the user in a course.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $courseId = (int) $request->input('course_id');

        // Check if already enrolled
        $existing = CourseEnrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->first();

        if ($existing) {
            return back()->with('error', 'You are already enrolled in this course.');
        }

        // Create enrollment (uses created_at timestamp automatically)
        CourseEnrollment::create([
            'user_id' => $user->id,
            'course_id' => $courseId,
            'role' => 'student',
            'approved' => 'y', // Auto-approve for now
            'privileges' => 0,
            'last_cid' => 0,
        ]);

        return back()->with('success', 'Successfully enrolled in the course.');
    }

    /**
     * Unenroll the user from a course.
     */
    public function destroy(Request $request, $courseId)
    {
        $user = $request->user();
        $courseId = (int) $courseId;

        // Check if enrolled and get role for validation
        $enrollment = CourseEnrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->first();

        if (! $enrollment) {
            return back()->with('error', 'You are not enrolled in this course.');
        }

        // Don't allow instructors to unenroll from courses they teach
        if ($enrollment->role === 'instructor') {
            return back()->with('error', 'Instructors cannot leave their own course.');
        }

        // Use query builder delete for composite key tables
        CourseEnrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->delete();

        return back()->with('success', 'You have left the course.');
    }

    /**
     * Get enrollment status for a course (API).
     */
    public function status(Request $request, $courseId)
    {
        $user = $request->user();

        $enrollment = CourseEnrollment::where('user_id', $user->id)
            ->where('course_id', (int) $courseId)
            ->first();

        return response()->json([
            'is_enrolled' => $enrollment !== null,
            'status' => $enrollment?->approved,
            'role' => $enrollment?->role,
        ]);
    }
}
