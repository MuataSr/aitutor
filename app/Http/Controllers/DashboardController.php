<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CalendarEvent;
use App\Models\User;

class DashboardController extends Controller
{
    /**
     * Show the student dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get user's enrolled courses with course details
        $enrollments = CourseEnrollment::where('user_id', $user->id)
            ->where('approved', 'y')
            ->with('course')
            ->get();

        $courses = $enrollments->map(function ($enrollment) {
            $course = $enrollment->course;
            return [
                'id' => $course->id,
                'title' => $course->title,
                'code' => $course->course_code ?? 'CRS' . $course->id,
                'nextTask' => 'Continue learning', // Placeholder for next task
                'progress' => $this->calculateCourseProgress($course, $enrollment),
                'instructor' => 'TBA', // Would need instructor relationship
                'students' => 0, // Would need to count enrollments
                'pulse' => false,
            ];
        });

        // Get upcoming deadlines from calendar
        $upcomingDeadlines = CalendarEvent::where('user_id', $user->id)
            ->where('event_date', '>=', now())
            ->where('event_type', 'assignment')
            ->orderBy('event_date', 'asc')
            ->limit(5)
            ->get()
            ->map(function ($event) {
                return [
                    'course' => 'Task',
                    'task' => $event->title,
                    'date' => $event->event_date->format('M j'),
                    'urgent' => $event->event_date->isToday() || $event->event_date->isTomorrow(),
                ];
            });

        // If no deadlines, provide sample ones
        if ($upcomingDeadlines->isEmpty()) {
            $upcomingDeadlines = collect([
                ['course' => 'Sample', 'task' => 'Complete your first assignment', 'date' => 'Jan 1', 'urgent' => false],
            ]);
        }

        // Get recent activities (placeholder for now)
        $recentActivity = collect([
            ['type' => 'grade', 'text' => 'Welcome to AiTutor!', 'time' => 'Just now'],
        ]);

        return Inertia::render('Dashboard', [
            'user' => [
                'name' => $user->name,
                'firstName' => explode(' ', $user->name)[0],
            ],
            'courses' => $courses,
            'recentActivity' => $recentActivity,
            'upcomingDeadlines' => $upcomingDeadlines,
            'stats' => [
                'tasksDue' => 0,
                'messages' => 0,
                'avgGrade' => null,
                'streak' => 0,
            ],
        ]);
    }

    /**
     * Calculate course progress based on completed content.
     */
    protected function calculateCourseProgress($course, $enrollment)
    {
        // For now, return a placeholder progress
        // Would need content/completion tracking to calculate real progress
        return 0;
    }
}
