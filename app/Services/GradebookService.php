<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\GradebookSnapshot;
use App\Models\InterventionRecommendation;
use App\Models\LessonCompletion;
use App\Models\RiskPrediction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GradebookService
{
    protected AiCurriculumService $aiService;

    public function __construct(AiCurriculumService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Calculate a student's overall grade for a course.
     */
    public function calculateStudentGrade(int $userId, int $courseId): ?float
    {
        $attempts = AssessmentAttempt::where('user_id', $userId)
            ->whereHas('assessment', function ($query) use ($courseId) {
                $query->where('course_id', $courseId);
            })
            ->whereNotNull('score')
            ->whereNotNull('completed_at')
            ->orderBy('completed_at', 'desc')
            ->get();

        if ($attempts->isEmpty()) {
            return null;
        }

        // Weighted average by recency (more recent = more weight)
        $totalWeight = 0;
        $weightedSum = 0;

        foreach ($attempts as $index => $attempt) {
            $weight = 1 / (1 + $index * 0.1);
            $totalWeight += $weight;
            $weightedSum += $attempt->score * $weight;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    /**
     * Get grade trend data for a student.
     */
    public function getGradeTrend(int $userId, int $courseId, int $days = 30): array
    {
        return GradebookSnapshot::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->whereDate('date', '>=', now()->subDays($days))
            ->orderBy('date')
            ->get(['date', 'average_score', 'trend_direction', 'completed_lessons'])
            ->toArray();
    }

    /**
     * Get all students' grades for a course (for gradebook view).
     */
    public function getCourseGradebook(int $courseId): array
    {
        $enrollments = DB::table('course_enrollment')
            ->where('course_id', $courseId)
            ->where('approved', 'y')
            ->where('role', 'student')
            ->pluck('user_id');

        $students = [];
        foreach ($enrollments as $userId) {
            $student = User::find($userId);
            if (!$student) continue;

            $grade = $this->calculateStudentGrade($userId, $courseId);
            $trend = $this->getGradeTrend($userId, $courseId, 14);
            $completion = LessonCompletion::getCourseCompletionPercentage($userId, $courseId);
            $risk = RiskPrediction::getLatest($userId, $courseId);

            $students[] = [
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
                'attempts_count' => AssessmentAttempt::where('user_id', $userId)
                    ->whereHas('assessment', fn($q) => $q->where('course_id', $courseId))
                    ->count(),
                'risk_score' => $risk?->risk_score ?? 0,
                'risk_level' => $risk?->risk_level ?? 'minimal',
                'last_activity' => $this->getLastActivity($userId, $courseId),
            ];
        }

        return $students;
    }

    /**
     * Get at-risk students for a course.
     */
    public function getAtRiskStudents(int $courseId, int $threshold = 50): array
    {
        $atRisk = RiskPrediction::getAtRiskStudents($courseId, $threshold);

        return array_map(function ($prediction) {
            $student = User::find($prediction['user_id']);
            return [
                'user' => [
                    'id' => $student?->id,
                    'name' => $student?->name,
                    'email' => $student?->email,
                    'avatar' => $student?->avatar,
                ],
                'risk_score' => $prediction['risk_score'],
                'risk_level' => $this->getRiskLevel($prediction['risk_score']),
                'risk_factors' => $prediction['risk_factors'] ?? [],
                'predicted_outcome' => $prediction['predicted_outcome'],
                'confidence' => $prediction['confidence_level'],
                'grade' => $this->calculateStudentGrade($prediction['user_id'], $prediction['course_id']),
                'generated_at' => $prediction['generated_at'],
            ];
        }, $atRisk);
    }

    /**
     * Take a daily snapshot of grades for all students in a course.
     */
    public function takeDailySnapshot(int $courseId): void
    {
        $enrollments = DB::table('course_enrollment')
            ->where('course_id', $courseId)
            ->where('approved', 'y')
            ->where('role', 'student')
            ->pluck('user_id');

        foreach ($enrollments as $userId) {
            $grade = $this->calculateStudentGrade($userId, $courseId);
            $completion = LessonCompletion::getCourseCompletionPercentage($userId, $courseId);
            $attemptsCount = AssessmentAttempt::where('user_id', $userId)
                ->whereHas('assessment', fn($q) => $q->where('course_id', $courseId))
                ->count();

            $trend = $this->getGradeTrend($userId, $courseId, 7);
            $trendDirection = GradebookSnapshot::calculateTrend(
                array_column($trend, 'average_score')
            );

            GradebookSnapshot::updateOrCreate(
                ['user_id' => $userId, 'course_id' => $courseId, 'date' => today()],
                [
                    'average_score' => $grade,
                    'completed_lessons' => $completion,
                    'attempts_count' => $attemptsCount,
                    'trend_direction' => $trendDirection,
                ]
            );
        }

        Log::info('GradebookService: Daily snapshots taken', ['course_id' => $courseId]);
    }

    /**
     * Generate AI risk prediction for a student.
     */
    public function generateRiskPrediction(int $userId, int $courseId): RiskPrediction
    {
        $studentData = $this->getStudentDataForAI($userId, $courseId);

        // Call AI to analyze and generate prediction
        $aiPrediction = $this->aiService->analyzeStudentRisk($studentData);

        $prediction = RiskPrediction::updateOrCreate(
            ['user_id' => $userId, 'course_id' => $courseId],
            [
                'risk_score' => $aiPrediction['risk_score'],
                'risk_factors' => $aiPrediction['risk_factors'],
                'predicted_outcome' => $aiPrediction['outcome'],
                'confidence_level' => $aiPrediction['confidence'],
                'days_until_risk' => $aiPrediction['days_until_risk'] ?? null,
                'analysis_context' => $studentData,
                'generated_at' => now(),
            ]
        );

        // If risk is high, generate intervention recommendation
        if ($aiPrediction['risk_score'] >= 50) {
            $this->generateIntervention($userId, $courseId, $prediction->id);
        }

        return $prediction;
    }

    /**
     * Generate AI intervention recommendation.
     */
    public function generateIntervention(int $userId, int $courseId, int $riskPredictionId): InterventionRecommendation
    {
        $studentData = $this->getStudentDataForAI($userId, $courseId);
        $risk = RiskPrediction::find($riskPredictionId);

        $aiIntervention = $this->aiService->generateIntervention($studentData, $risk?->toArray() ?? []);

        return InterventionRecommendation::create([
            'user_id' => $userId,
            'course_id' => $courseId,
            'risk_prediction_id' => $riskPredictionId,
            'recommendation' => $aiIntervention['recommendation'],
            'rationale' => $aiIntervention['rationale'],
            'priority' => $this->mapPriority($risk?->risk_score ?? 0),
            'category' => $aiIntervention['category'] ?? 'general',
        ]);
    }

    /**
     * Get student data formatted for AI analysis.
     */
    protected function getStudentDataForAI(int $userId, int $courseId): array
    {
        $student = User::find($userId);
        $course = Course::find($courseId);

        $attempts = AssessmentAttempt::where('user_id', $userId)
            ->whereHas('assessment', fn($q) => $q->where('course_id', $courseId))
            ->with('assessment:id,title,type')
            ->orderBy('completed_at', 'desc')
            ->limit(10)
            ->get(['id', 'assessment_id', 'score', 'completed_at', 'feedback_summary']);

        $trend = $this->getGradeTrend($userId, $courseId, 30);
        $completion = LessonCompletion::getCourseCompletionPercentage($userId, $courseId);

        return [
            'student' => [
                'name' => $student?->name,
                'email' => $student?->email,
            ],
            'course' => [
                'title' => $course?->title,
                'id' => $courseId,
            ],
            'current_grade' => $this->calculateStudentGrade($userId, $courseId),
            'completion_percentage' => $completion,
            'assessment_attempts' => $attempts->map(fn($a) => [
                'id' => $a->id,
                'title' => $a->assessment?->title,
                'type' => $a->assessment?->type,
                'score' => $a->score,
                'completed_at' => $a->completed_at?->toIso8601String(),
                'feedback' => $a->feedback_summary,
            ])->toArray(),
            'grade_trend' => $trend,
            'trend_direction' => !empty($trend) ? (end($trend)['trend_direction'] ?? 'stable') : 'stable',
        ];
    }

    /**
     * Run full analysis for all students in a course.
     */
    public function runFullAnalysis(int $courseId): array
    {
        $enrollments = DB::table('course_enrollment')
            ->where('course_id', $courseId)
            ->where('approved', 'y')
            ->where('role', 'student')
            ->pluck('user_id');

        $predictions = [];
        foreach ($enrollments as $userId) {
            $predictions[] = $this->generateRiskPrediction($userId, $courseId);
        }

        return [
            'course_id' => $courseId,
            'students_analyzed' => count($predictions),
            'at_risk_count' => collect($predictions)->where('risk_score', '>=', 50)->count(),
            'predictions' => $predictions,
        ];
    }

    // ==================== HELPER METHODS ====================

    protected function formatGrade(?float $grade): string
    {
        if ($grade === null) return '--';
        if ($grade >= 90) return 'A';
        if ($grade >= 80) return 'B';
        if ($grade >= 70) return 'C';
        if ($grade >= 60) return 'D';
        return 'F';
    }

    protected function getRiskLevel(int $score): string
    {
        if ($score >= 80) return 'critical';
        if ($score >= 60) return 'high';
        if ($score >= 40) return 'medium';
        if ($score >= 20) return 'low';
        return 'minimal';
    }

    protected function mapPriority(int $riskScore): string
    {
        if ($riskScore >= 80) return 'urgent';
        if ($riskScore >= 60) return 'high';
        if ($riskScore >= 40) return 'medium';
        return 'low';
    }

    protected function getLastActivity(int $userId, int $courseId): ?string
    {
        $lastAttempt = AssessmentAttempt::where('user_id', $userId)
            ->whereHas('assessment', fn($q) => $q->where('course_id', $courseId))
            ->orderBy('completed_at', 'desc')
            ->value('completed_at');

        $lastCompletion = LessonCompletion::where('user_id', $userId)
            ->whereIn('content_id', function ($q) use ($courseId) {
                $q->select('id')->from('contents')->where('course_id', $courseId);
            })
            ->orderBy('completed_at', 'desc')
            ->value('completed_at');

        $latest = max($lastAttempt?->timestamp ?? 0, $lastCompletion?->timestamp ?? 0);

        return $latest ? now()->parse($latest)->toIso8601String() : null;
    }
}
