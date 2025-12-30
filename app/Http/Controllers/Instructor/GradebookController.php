<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\InterventionRecommendation;
use App\Models\RiskPrediction;
use App\Services\GradebookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class GradebookController extends Controller
{
    protected GradebookService $gradebookService;

    public function __construct(GradebookService $gradebookService)
    {
        $this->gradebookService = $gradebookService;
    }

    /**
     * Display the course gradebook.
     */
    public function index(Request $request, Course $course)
    {
        $gradebook = $this->gradebookService->getCourseGradebook($course->id);
        $atRiskStudents = $this->gradebookService->getAtRiskStudents($course->id);

        return response()->json([
            'status' => 'success',
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'student_count' => $course->student_count,
            ],
            'gradebook' => $gradebook,
            'at_risk_count' => count($atRiskStudents),
            'at_risk_students' => $atRiskStudents,
            'summary' => $this->getGradebookSummary($gradebook),
        ]);
    }

    /**
     * Display a student's detailed report.
     */
    public function studentReport(Request $request, Course $course, $userId)
    {
        $studentData = $this->getStudentReport($course->id, $userId);

        return response()->json([
            'status' => 'success',
            'student' => $studentData,
        ]);
    }

    /**
     * Get at-risk students for a course.
     */
    public function atRiskStudents(Request $request, Course $course)
    {
        $threshold = $request->input('threshold', 50);
        $atRiskStudents = $this->gradebookService->getAtRiskStudents($course->id, $threshold);

        return response()->json([
            'status' => 'success',
            'threshold' => $threshold,
            'count' => count($atRiskStudents),
            'students' => $atRiskStudents,
        ]);
    }

    /**
     * Run AI analysis for all students in a course.
     */
    public function analyze(Request $request, Course $course)
    {
        $validated = $request->validate([
            'students' => 'nullable|array', // Specific students or null for all
            'generate_interventions' => 'nullable|boolean',
        ]);

        try {
            $result = $this->gradebookService->runFullAnalysis($course->id);

            Log::info('GradebookController: Full analysis completed', [
                'course_id' => $course->id,
                'students_analyzed' => $result['students_analyzed'],
                'at_risk_count' => $result['at_risk_count'],
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Analysis completed successfully',
                'results' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error('GradebookController: Analysis failed', [
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Analysis failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Analyze a specific student.
     */
    public function analyzeStudent(Request $request, Course $course, $userId)
    {
        try {
            $prediction = $this->gradebookService->generateRiskPrediction($userId, $course->id);

            Log::info('GradebookController: Student analysis completed', [
                'course_id' => $course->id,
                'user_id' => $userId,
                'risk_score' => $prediction->risk_score,
            ]);

            return response()->json([
                'status' => 'success',
                'prediction' => [
                    'user_id' => $prediction->user_id,
                    'risk_score' => $prediction->risk_score,
                    'risk_level' => $prediction->risk_level,
                    'risk_factors' => $prediction->risk_factors,
                    'predicted_outcome' => $prediction->predicted_outcome,
                    'confidence' => $prediction->confidence_level,
                    'generated_at' => $prediction->generated_at->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('GradebookController: Student analysis failed', [
                'course_id' => $course->id,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Analysis failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get interventions for a course.
     */
    public function interventions(Request $request, Course $course)
    {
        $status = $request->input('status', 'pending');

        $interventions = InterventionRecommendation::where('course_id', $course->id)
            ->when($status !== 'all', function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->with('user:id,name,email,avatar')
            ->orderByRaw("
                CASE priority
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
            ")
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'count' => $interventions->count(),
            'interventions' => $interventions,
        ]);
    }

    /**
     * Update intervention status.
     */
    public function updateIntervention(Request $request, InterventionRecommendation $intervention)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:pending,acknowledged,in_progress,completed,dismissed',
            'notes' => 'nullable|string',
        ]);

        $intervention->update($validated);

        if ($validated['status'] === 'completed' && !$intervention->completed_at) {
            $intervention->update(['completed_at' => now()]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Intervention updated',
            'intervention' => $intervention,
        ]);
    }

    /**
     * Get dashboard risk summary.
     */
    public function dashboardRiskSummary()
    {
        $courses = Course::whereHas('enrolledUsers', function ($query) {
            $query->where('role', 'instructor');
        })->get();

        $summary = [];

        foreach ($courses as $course) {
            $atRisk = RiskPrediction::getAtRiskStudents($course->id);
            $urgent = collect($atRisk)->where('risk_score', '>=', 80)->count();

            $summary[] = [
                'course' => [
                    'id' => $course->id,
                    'title' => $course->title,
                ],
                'total_students' => $course->student_count,
                'at_risk_count' => count($atRisk),
                'urgent_count' => $urgent,
                'pending_interventions' => $course->pending_interventions_count,
            ];
        }

        $totalAtRisk = array_sum(array_column($summary, 'at_risk_count'));
        $totalUrgent = array_sum(array_column($summary, 'urgent_count'));

        return response()->json([
            'status' => 'success',
            'summary' => [
                'total_courses' => count($courses),
                'total_at_risk' => $totalAtRisk,
                'total_urgent' => $totalUrgent,
                'courses' => $summary,
            ],
        ]);
    }

    /**
     * Take daily snapshot for a course.
     */
    public function takeSnapshot(Request $request, Course $course)
    {
        try {
            $this->gradebookService->takeDailySnapshot($course->id);

            return response()->json([
                'status' => 'success',
                'message' => 'Daily snapshot taken',
            ]);
        } catch (\Exception $e) {
            Log::error('GradebookController: Snapshot failed', [
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Snapshot failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get helper: Student report data.
     */
    protected function getStudentReport(int $courseId, int $userId): array
    {
        $student = \App\Models\User::find($userId);
        if (!$student) {
            return [];
        }

        $grade = $this->gradebookService->calculateStudentGrade($userId, $courseId);
        $trend = $this->gradebookService->getGradeTrend($userId, $courseId, 30);
        $completion = \App\Models\LessonCompletion::getCourseCompletionPercentage($userId, $courseId);
        $prediction = RiskPrediction::getLatest($userId, $courseId);
        $interventions = InterventionRecommendation::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->orderBy('created_at', 'desc')
            ->get();

        return [
            'user' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'avatar' => $student->avatar,
            ],
            'grade' => $grade,
            'grade_display' => $this->formatGrade($grade),
            'completion_percentage' => $completion,
            'trend' => !empty($trend) ? end($trend)['trend_direction'] ?? 'stable' : 'stable',
            'trend_data' => $trend,
            'risk' => $prediction ? [
                'score' => $prediction->risk_score,
                'level' => $prediction->risk_level,
                'factors' => $prediction->risk_factors,
                'outcome' => $prediction->predicted_outcome,
                'generated_at' => $prediction->generated_at->toIso8601String(),
            ] : null,
            'interventions' => $interventions,
        ];
    }

    /**
     * Get helper: Gradebook summary stats.
     */
    protected function getGradebookSummary(array $gradebook): array
    {
        $grades = array_filter(array_column($gradebook, 'grade'));
        $completions = array_column($gradebook, 'completion_percentage');
        $atRisk = array_filter($gradebook, fn($s) => ($s['risk_score'] ?? 0) >= 50);

        return [
            'total_students' => count($gradebook),
            'average_grade' => !empty($grades) ? round(array_sum($grades) / count($grades), 2) : null,
            'average_completion' => !empty($completions) ? round(array_sum($completions) / count($completions), 2) : 0,
            'at_risk_count' => count($atRisk),
            'passing_students' => count(array_filter($grades, fn($g) => $g >= 70)),
        ];
    }

    /**
     * Format grade for display.
     */
    protected function formatGrade(?float $grade): string
    {
        if ($grade === null) return '--';
        if ($grade >= 90) return 'A';
        if ($grade >= 80) return 'B';
        if ($grade >= 70) return 'C';
        if ($grade >= 60) return 'D';
        return 'F';
    }
}
