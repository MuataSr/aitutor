<?php

namespace App\Services;

use App\Models\Cohort;
use App\Models\CohortMember;
use App\Models\CohortInvitation;
use App\Models\Course;
use App\Models\User;
use App\Models\RiskPrediction;
use App\Models\GradebookSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CohortMatchingService
{
    protected GradebookService $gradebookService;

    public function __construct(GradebookService $gradebookService)
    {
        $this->gradebookService = $gradebookService;
    }

    /**
     * Find study partners for a student in a course.
     * Returns matches with compatibility scores and reasons.
     */
    public function findStudyPartners(User $student, Course $course, int $limit = 5): array
    {
        // Get enrolled students excluding current student and existing cohort members
        $enrolledUserIds = $this->getEnrolledUserIds($course, $student->id);

        if (count($enrolledUserIds) < 2) {
            return [];
        }

        // Get student's performance data
        $studentData = $this->getStudentPerformanceData($student, $course);

        $matches = [];

        foreach ($enrolledUserIds as $otherUserId) {
            $otherUser = User::find($otherUserId);
            if (!$otherUser) continue;

            $otherData = $this->getStudentPerformanceData($otherUser, $course);

            $compatibility = $this->calculateCompatibility($studentData, $otherData);

            if ($compatibility['score'] >= 40) { // Minimum threshold
                $matches[] = [
                    'user' => $otherUser,
                    'compatibility_score' => $compatibility['score'],
                    'reasons' => $compatibility['reasons'],
                    'match_data' => $compatibility['data'],
                ];
            }
        }

        // Sort by compatibility score descending
        usort($matches, fn($a, $b) => $b['compatibility_score'] <=> $a['compatibility_score']);

        return array_slice($matches, 0, $limit);
    }

    /**
     * Create AI-suggested study cohorts for a course.
     */
    public function generateSuggestedCohorts(Course $course, int $cohortSize = 4): array
    {
        $enrolledUserIds = $this->getEnrolledUserIds($course);

        if (count($enrolledUserIds) < $cohortSize) {
            return [];
        }

        // Get performance data for all students
        $studentsData = [];
        foreach ($enrolledUserIds as $userId) {
            $user = User::find($userId);
            if ($user) {
                $studentsData[$userId] = $this->getStudentPerformanceData($user, $course);
            }
        }

        // Cluster students by similarity
        $cohorts = $this->clusterStudents($studentsData, $cohortSize);

        $createdCohorts = [];

        foreach ($cohorts as $index => $cohortUserIds) {
            if (count($cohortUserIds) < 2) continue; // Skip single-person groups

            $cohort = $this->createCohortFromMatch(
                $course,
                $cohortUserIds,
                $studentsData,
                $index
            );

            $createdCohorts[] = $cohort;
        }

        Log::info("Generated " . count($createdCohorts) . " AI-suggested cohorts for course {$course->id}");

        return $createdCohorts;
    }

    /**
     * Create a cohort from clustered student matches.
     */
    protected function createCohortFromMatch(
        Course $course,
        array $userIds,
        array $studentsData,
        int $index
    ): Cohort {
        // Calculate average compatibility score for naming
        $totalScore = 0;
        $pairCount = 0;
        foreach ($userIds as $i => $uid1) {
            foreach ($userIds as $j => $uid2) {
                if ($i < $j) {
                    $comp = $this->calculateCompatibility($studentsData[$uid1], $studentsData[$uid2]);
                    $totalScore += $comp['score'];
                    $pairCount++;
                }
            }
        }
        $avgScore = $pairCount > 0 ? round($totalScore / $pairCount) : 70;

        // Find top reason for description
        $reasons = [];
        foreach ($userIds as $uid) {
            if (isset($studentsData[$uid])) {
                if ($studentsData[$uid]['trend'] === 'declining') {
                    $reasons[] = 'students who need extra support';
                } elseif ($studentsData[$uid]['risk_score'] > 60) {
                    $reasons[] = 'at-risk students';
                }
            }
        }
        $reasonText = !empty($reasons) ? implode(', ', array_unique($reasons)) : 'similar learning patterns';

        return Cohort::create([
            'course_id' => $course->id,
            'name' => 'Study Group ' . ($index + 1) . ' - ' . now()->format('M d'),
            'description' => "AI-suggested group for {$reasonText} (compatibility: {$avgScore}%)",
            'type' => Cohort::TYPE_STUDY,
            'match_criteria' => ['avg_compatibility' => $avgScore, 'member_count' => count($userIds)],
            'is_ai_suggested' => true,
            'max_members' => count($userIds) + 2, // Allow room for 2 more
            'status' => 'active',
        ]);
    }

    /**
     * Create a cohort with AI-suggested members.
     */
    public function createSuggestedCohort(
        Course $course,
        User $creator,
        array $matchedUserIds,
        array $matchData
    ): Cohort {
        return DB::transaction(function () use ($course, $creator, $matchedUserIds, $matchData) {
            $cohort = Cohort::create([
                'course_id' => $course->id,
                'name' => $this->generateCohortName($matchData),
                'description' => $this->generateCohortDescription($matchData),
                'type' => Cohort::TYPE_STUDY,
                'match_criteria' => $matchData,
                'is_ai_suggested' => true,
                'max_members' => count($matchedUserIds) + 1,
                'status' => 'active',
            ]);

            // Add creator as owner
            $cohort->addMember($creator, CohortMember::ROLE_OWNER);

            // Add matched users
            foreach ($matchedUserIds as $userId) {
                $user = User::find($userId);
                if ($user) {
                    $cohort->addMember($user);
                }
            }

            return $cohort;
        });
    }

    /**
     * Send AI-suggested study partner invitations.
     */
    public function sendMatchInvitations(
        User $student,
        Course $course,
        array $matches
    ): int {
        $invitedCount = 0;

        foreach ($matches as $match) {
            // Check for existing invitation or membership
            $exists = CohortInvitation::where('user_id', $match['user']->id)
                ->where('cohort_id', function ($query) use ($student, $course) {
                    $query->select('id')
                        ->from('cohorts')
                        ->where('course_id', $course->id)
                        ->where('is_ai_suggested', true)
                        ->whereHas('members', fn($q) => $q->where('user_id', $student->id));
                })
                ->exists();

            if ($exists) continue;

            // Create invitation (would need a "suggested cohort" concept)
            // For now, we store match suggestions in notifications
            $notificationService = new NotificationService();
            $notificationService->systemNotification(
                $match['user'],
                'Study Partner Suggestion',
                "You and {$student->name} have similar learning patterns. Consider forming a study group!",
                "/course/{$course->id}#cohorts"
            );

            $invitedCount++;
        }

        return $invitedCount;
    }

    /**
     * Calculate compatibility score between two students.
     */
    protected function calculateCompatibility(array $data1, array $data2): array
    {
        $score = 0;
        $reasons = [];
        $data = [];

        // Risk score similarity (40% weight)
        $riskDiff = abs($data1['risk_score'] - $data2['risk_score']);
        $riskScore = max(0, 40 - ($riskDiff * 0.4));
        if ($riskScore > 20) {
            $score += $riskScore;
            $data['risk_similarity'] = $riskScore;
            if ($riskDiff < 15) {
                $reasons[] = 'Similar risk profiles';
            }
        }

        // Grade trend direction (25% weight)
        if ($data1['trend'] === $data2['trend']) {
            $score += 25;
            $data['trend_match'] = true;
            $trendLabel = match ($data1['trend']) {
                'improving' => 'both improving',
                'declining' => 'both struggling',
                default => 'similar progress',
            };
            $reasons[] = "You're {$trendLabel}";
        } else {
            $data['trend_match'] = false;
            // Opposite trends can still be valuable - mentors/mentees
            if (($data1['trend'] === 'improving' && $data2['trend'] === 'declining') ||
                ($data1['trend'] === 'declining' && $data2['trend'] === 'improving')) {
                $score += 15;
                $reasons[] = 'Could help each other';
            }
        }

        // Completion rate similarity (20% weight)
        $completionDiff = abs($data1['completion_rate'] - $data2['completion_rate']);
        $completionScore = max(0, 20 - ($completionDiff * 0.2));
        $score += $completionScore;
        $data['completion_similarity'] = $completionScore;

        // Performance level (15% weight)
        $performanceDiff = abs($data1['avg_score'] - $data2['avg_score']);
        $performanceScore = max(0, 15 - ($performanceDiff * 0.15));
        $score += $performanceScore;
        $data['performance_similarity'] = $performanceScore;

        if ($performanceDiff < 15) {
            $reasons[] = 'Similar performance levels';
        }

        return [
            'score' => round($score, 1),
            'reasons' => $reasons,
            'data' => $data,
        ];
    }

    /**
     * Cluster students into cohorts based on similarity.
     */
    protected function clusterStudents(array $studentsData, int $cohortSize): array
    {
        $userIds = array_keys($studentsData);
        $cohorts = [];
        $unassigned = $userIds;

        while (count($unassigned) >= $cohortSize) {
            $cohort = array_splice($unassigned, 0, $cohortSize);
            $cohorts[] = $cohort;
        }

        // Distribute remaining students to closest-matching cohorts
        if (!empty($unassigned)) {
            foreach ($unassigned as $userId) {
                $bestCohort = 0;
                $bestScore = -1;

                foreach ($cohorts as $idx => $cohort) {
                    $avgScore = 0;
                    foreach ($cohort as $memberId) {
                        $compatibility = $this->calculateCompatibility(
                            $studentsData[$userId],
                            $studentsData[$memberId]
                        );
                        $avgScore += $compatibility['score'];
                    }
                    $avgScore /= count($cohort);

                    if ($avgScore > $bestScore) {
                        $bestScore = $avgScore;
                        $bestCohort = $idx;
                    }
                }

                $cohorts[$bestCohort][] = $userId;
            }
        }

        return $cohorts;
    }

    /**
     * Get enrolled user IDs for a course.
     */
    protected function getEnrolledUserIds(Course $course, ?int $excludeUserId = null): array
    {
        $query = $course->enrollments()
            ->where('status', 'active')
            ->where('role', 'student')
            ->pluck('user_id');

        $userIds = $query->toArray();

        if ($excludeUserId) {
            $userIds = array_filter($userIds, fn($id) => $id !== $excludeUserId);
        }

        return array_values($userIds);
    }

    /**
     * Get student performance data for matching.
     */
    protected function getStudentPerformanceData(User $user, Course $course): array
    {
        // Get risk prediction
        $risk = RiskPrediction::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->latest()
            ->first();

        // Get gradebook snapshot
        $snapshot = GradebookSnapshot::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->latest()
            ->first();

        // Calculate current grade from assessments
        $avgScore = $this->gradebookService->calculateStudentGrade($user->id, $course->id) ?? 0;

        return [
            'user_id' => $user->id,
            'name' => $user->name,
            'risk_score' => $risk?->risk_score ?? 50,
            'trend' => $risk?->trend_direction ?? 'stable',
            'completion_rate' => $snapshot?->completion_percentage ?? 0,
            'avg_score' => $avgScore,
            'assessments_count' => count($studentData['assessments'] ?? []),
        ];
    }

    /**
     * Generate a cohort name based on match data.
     */
    protected function generateCohortName(array $matchData): string
    {
        $types = [
            'study' => 'Study Group',
            'support' => 'Support Circle',
            'project' => 'Project Team',
        ];

        $type = $matchData['type'] ?? 'study';
        $baseName = $types[$type] ?? 'Study Group';

        return $baseName . ' - ' . now()->format('M d');
    }

    /**
     * Generate cohort description with AI reasoning.
     */
    protected function generateCohortDescription(array $matchData): string
    {
        $reasons = $matchData['top_reasons'] ?? [];

        if (empty($reasons)) {
            return 'A dynamically formed study group based on similar learning patterns.';
        }

        return 'Formed because: ' . implode('. ', array_slice($reasons, 0, 3)) . '.';
    }
}
