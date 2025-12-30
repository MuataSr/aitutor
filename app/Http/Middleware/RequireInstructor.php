<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireInstructor
{
    /**
     * Handle an incoming request.
     *
     * Ensures the user is an instructor for the course being accessed.
     * For global routes, checks if user teaches any course.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        $user = $request->user();

        // Check if user is admin (admins have all privileges)
        $isAdmin = \App\Models\Admin::where('login', $user->email)->exists();
        if ($isAdmin) {
            return $next($request);
        }

        // For course-specific routes, check course instructor status
        $courseId = $request->route('course');
        if ($courseId) {
            $isInstructor = $user->isInstructorFor($courseId);
            if (!$isInstructor) {
                abort(403, 'Instructor access required for this course.');
            }
            return $next($request);
        }

        // For global routes, check if user teaches any course
        $teachesAny = $user->teachingCourses()->exists();
        if (!$teachesAny) {
            abort(403, 'Instructor privileges required.');
        }

        return $next($request);
    }
}
