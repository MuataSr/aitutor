<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Instructor\CourseGeneratorController;
use App\Http\Controllers\Instructor\AssessmentController;
use App\Http\Controllers\Instructor\GradebookController;
use App\Http\Controllers\Reader\ChatController;
use App\Http\Controllers\GlossaryTermController;
use App\Http\Controllers\Reader\CommentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\EnrollmentController;
use App\Models\Course;
use App\Models\Content;

// Authentication routes (guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Logout (must be POST for security)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Root - redirect based on auth status
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'instructor'
            ? redirect()->route('instructor.dashboard')
            : redirect()->route('dashboard');
    }
    return redirect()->route('login');
})->name('root');

// Dashboard (authenticated users only)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware('auth');

Route::get('/course/reader', function () {
    return Inertia::render('Course/Reader');
})->name('course.reader')
    ->middleware('auth');

Route::get('/course/{course}', function (Course $course) {
    $user = auth()->user();
    $isEnrolled = false;
    $enrollmentStatus = null;

    if ($user) {
        $enrollment = $course->enrollments()->where('user_id', $user->id)->first();
        $isEnrolled = $enrollment !== null && $enrollment->approved === 'y';
        $enrollmentStatus = $enrollment?->approved;
    }

    return Inertia::render('Course/Show', [
        'course' => $course->load(['modules', 'contents']),
        'isEnrolled' => $isEnrolled,
        'enrollmentStatus' => $enrollmentStatus,
    ]);
})->name('course.show');

Route::get('/course/{course}/lesson/{lesson}', function (Course $course, Content $lesson) {
    return Inertia::render('Course/LessonShow', [
        'course' => $course,
        'lesson' => $lesson,
    ]);
})->name('course.lesson.show')
    ->middleware('auth');

Route::get('/instructor/create', function () {
    return Inertia::render('Instructor/Create');
})->name('instructor.create')
    ->middleware('instructor');

Route::get('/instructor/dashboard', function () {
    return Inertia::render('Instructor/Dashboard');
})->name('instructor.dashboard')
    ->middleware('instructor');

Route::post('/instructor/course/generate', [CourseGeneratorController::class, 'upload'])
    ->name('instructor.course.generate')
    ->middleware('instructor');

Route::post('/instructor/course/store', [CourseGeneratorController::class, 'store'])
    ->name('instructor.course.store')
    ->middleware('instructor');

Route::get('/instructor/test-ai', [CourseGeneratorController::class, 'testConnection'])
    ->name('instructor.test-ai')
    ->middleware('instructor');

// AI Quiz/Assessment Generation
Route::post('/instructor/assessment/generate', [AssessmentController::class, 'generate'])
    ->name('instructor.assessment.generate')
    ->middleware('instructor');
Route::post('/instructor/assessment/store', [AssessmentController::class, 'store'])
    ->name('instructor.assessment.store')
    ->middleware('instructor');

// AI Chat endpoint for Reader Marginalia
Route::post('/reader/chat', [ChatController::class, 'chat'])
    ->name('reader.chat');

// AI Lesson Content Generation
Route::post('/reader/lesson/generate', [ChatController::class, 'generateLesson'])
    ->name('reader.lesson.generate');

// Social Marginalia - Comments
Route::get('/content/{content}/comments', [CommentController::class, 'index'])
    ->name('content.comments');
Route::post('/comments', [CommentController::class, 'store'])
    ->name('comments.store');
Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
    ->name('comments.destroy');

// ==================== THE ORACLE: AI GRADEBOOK ====================

// Course Gradebook
Route::get('/gradebook/{course}', [GradebookController::class, 'index'])
    ->name('gradebook.index')
    ->middleware('instructor');
Route::get('/gradebook/{course}/student/{user}', [GradebookController::class, 'studentReport'])
    ->name('gradebook.student')
    ->middleware('instructor');

// At-Risk Students
Route::get('/gradebook/{course}/at-risk', [GradebookController::class, 'atRiskStudents'])
    ->name('gradebook.at-risk')
    ->middleware('instructor');

// AI Analysis
Route::post('/gradebook/{course}/analyze', [GradebookController::class, 'analyze'])
    ->name('gradebook.analyze')
    ->middleware('instructor');
Route::post('/gradebook/{course}/student/{user}/analyze', [GradebookController::class, 'analyzeStudent'])
    ->name('gradebook.analyze.student')
    ->middleware('instructor');
Route::post('/gradebook/{course}/snapshot', [GradebookController::class, 'takeSnapshot'])
    ->name('gradebook.snapshot')
    ->middleware('instructor');

// Interventions
Route::get('/gradebook/{course}/interventions', [GradebookController::class, 'interventions'])
    ->name('gradebook.interventions')
    ->middleware('instructor');
Route::patch('/gradebook/interventions/{intervention}', [GradebookController::class, 'updateIntervention'])
    ->name('gradebook.intervention.update')
    ->middleware('instructor');

// Dashboard Risk Summary
Route::get('/dashboard/risk-summary', [GradebookController::class, 'dashboardRiskSummary'])
    ->name('dashboard.risk-summary');

// ==================== THE GLOSSARY: CONTEXT LENS ====================

// Course glossary
Route::get('/glossary/course/{course}', [GlossaryTermController::class, 'forCourse'])
    ->name('glossary.course');

// Lesson/Content glossary
Route::get('/glossary/content/{content}', [GlossaryTermController::class, 'forContent'])
    ->name('glossary.content');

// Generate glossary terms for a lesson (AI)
Route::post('/glossary/content/{content}/generate', [GlossaryTermController::class, 'generateForContent'])
    ->name('glossary.generate');

// CRUD operations
Route::post('/glossary', [GlossaryTermController::class, 'store'])
    ->name('glossary.store');
Route::get('/glossary/{glossaryTerm}', [GlossaryTermController::class, 'show'])
    ->name('glossary.show');
Route::patch('/glossary/{glossaryTerm}', [GlossaryTermController::class, 'update'])
    ->name('glossary.update');
Route::delete('/glossary/{glossaryTerm}', [GlossaryTermController::class, 'destroy'])
    ->name('glossary.destroy');

// Search
Route::get('/glossary/course/{course}/search', [GlossaryTermController::class, 'search'])
    ->name('glossary.search');

// ==================== NOTIFICATION STREAM ====================

use App\Http\Controllers\NotificationController;

// Get all notifications (paginated)
Route::get('/notifications', [NotificationController::class, 'index'])
    ->name('notifications.index');

// Get recent unread notifications (for dropdown)
Route::get('/notifications/recent', [NotificationController::class, 'recent'])
    ->name('notifications.recent');

// Get unread count (for bell badge)
Route::get('/notifications/count', [NotificationController::class, 'unreadCount'])
    ->name('notifications.count');

// Mark single notification as read
Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
    ->name('notifications.read');

// Mark all as read
Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
    ->name('notifications.read-all');

// Delete a notification
Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])
    ->name('notifications.destroy');

// Clear all read notifications
Route::delete('/notifications/clear/read', [NotificationController::class, 'clearRead'])
    ->name('notifications.clear-read');

// ==================== DYNAMIC COHORTS: AI STUDY GROUPS ====================

use App\Http\Controllers\CohortController;

// Course cohorts - list all cohorts for a course
Route::get('/course/{course}/cohorts', [CohortController::class, 'index'])
    ->name('course.cohorts');

// Get user's cohorts across all courses
Route::get('/cohorts/my', [CohortController::class, 'myCohorts'])
    ->name('cohorts.my');

// Get AI-suggested study partners for a course
Route::get('/course/{course}/cohorts/suggestions', [CohortController::class, 'suggestPartners'])
    ->name('course.cohorts.suggestions');

// Generate AI-suggested cohorts for a course (instructor/admin)
Route::post('/course/{course}/cohorts/generate', [CohortController::class, 'generateSuggested'])
    ->name('course.cohorts.generate');

// Create a new cohort manually
Route::post('/cohorts', [CohortController::class, 'store'])
    ->name('cohorts.store');

// Get a specific cohort with details
Route::get('/cohorts/{cohort}', [CohortController::class, 'show'])
    ->name('cohorts.show');

// Join an existing cohort
Route::post('/cohorts/{cohort}/join', [CohortController::class, 'join'])
    ->name('cohorts.join');

// Leave a cohort
Route::post('/cohorts/{cohort}/leave', [CohortController::class, 'leave'])
    ->name('cohorts.leave');

// Delete/archive a cohort (owner only)
Route::delete('/cohorts/{cohort}', [CohortController::class, 'destroy'])
    ->name('cohorts.destroy');

// ==================== USER PROFILE ====================

Route::get('/profile', [ProfileController::class, 'show'])
    ->name('profile.show')
    ->middleware('auth');
Route::patch('/profile', [ProfileController::class, 'update'])
    ->name('profile.update')
    ->middleware('auth');
Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
    ->name('profile.avatar')
    ->middleware('auth');
Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
    ->name('profile.password')
    ->middleware('auth');
Route::patch('/profile/notifications', [ProfileController::class, 'updateNotifications'])
    ->name('profile.notifications')
    ->middleware('auth');

// ==================== CALENDAR ====================

Route::get('/calendar', [CalendarController::class, 'index'])
    ->name('calendar.index');
Route::post('/calendar/events', [CalendarController::class, 'store'])
    ->name('calendar.events.store');
Route::patch('/calendar/events/{event}', [CalendarController::class, 'update'])
    ->name('calendar.events.update');
Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])
    ->name('calendar.events.destroy');
Route::get('/calendar/events', [CalendarController::class, 'getEvents'])
    ->name('calendar.events');

// ==================== COURSE ENROLLMENT ====================

Route::post('/enrollment', [EnrollmentController::class, 'store'])
    ->name('enrollment.store')
    ->middleware('auth');
Route::delete('/enrollment/{course}', [EnrollmentController::class, 'destroy'])
    ->name('enrollment.destroy')
    ->middleware('auth');
Route::get('/enrollment/{course}/status', [EnrollmentController::class, 'status'])
    ->name('enrollment.status')
    ->middleware('auth');

// ==================== THE CIPHER: LIVEKIT VIDEO CLASSROOM ====================

use App\Http\Controllers\CipherController;

Route::prefix('cipher')->group(function () {
    // Create a new session
    Route::post('/course/{course}/create', [CipherController::class, 'createSession'])
        ->name('cipher.create');

    // Join existing session
    Route::get('/session/{session}', [CipherController::class, 'joinSession'])
        ->name('cipher.join');

    // End a session
    Route::post('/session/{session}/end', [CipherController::class, 'endSession'])
        ->name('cipher.end');

    // List active sessions for a course
    Route::get('/course/{course}/sessions', [CipherController::class, 'listSessions'])
        ->name('cipher.list');
});
