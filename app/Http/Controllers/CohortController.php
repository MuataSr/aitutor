<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\CohortMember;
use App\Models\CohortInvitation;
use App\Models\Course;
use App\Models\User;
use App\Services\CohortMatchingService;
use App\Services\GradebookService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CohortController extends Controller
{
    protected CohortMatchingService $matchingService;

    public function __construct(CohortMatchingService $matchingService)
    {
        $this->matchingService = $matchingService;
    }

    /**
     * List all cohorts for a course.
     */
    public function index(Course $course): JsonResponse
    {
        $cohorts = Cohort::forCourse($course->id)
            ->active()
            ->with(['members.user', 'owner'])
            ->get()
            ->map(function ($cohort) {
                return [
                    'id' => $cohort->id,
                    'name' => $cohort->name,
                    'description' => $cohort->description,
                    'type' => $cohort->type,
                    'is_ai_suggested' => $cohort->is_ai_suggested,
                    'member_count' => $cohort->memberCount(),
                    'max_members' => $cohort->max_members,
                    'members' => $cohort->members->map(fn($m) => [
                        'id' => $m->user->id,
                        'name' => $m->user->name,
                        'role' => $m->role,
                    ]),
                    'owner' => $cohort->owner ? [
                        'id' => $cohort->owner->id,
                        'name' => $cohort->owner->name,
                    ] : null,
                    'created_at' => $cohort->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'status' => 'success',
            'cohorts' => $cohorts,
        ]);
    }

    /**
     * Get user's cohorts across all courses.
     */
    public function myCohorts(): JsonResponse
    {
        $user = Auth::user();

        $cohorts = Cohort::whereHas('members', fn($q) => $q->where('user_id', $user->id))
            ->active()
            ->with(['course', 'members.user'])
            ->get()
            ->map(function ($cohort) {
                return [
                    'id' => $cohort->id,
                    'name' => $cohort->name,
                    'course' => [
                        'id' => $cohort->course->id,
                        'title' => $cohort->course->title,
                    ],
                    'member_count' => $cohort->memberCount(),
                    'is_owner' => $cohort->isOwner($user->id),
                ];
            });

        return response()->json([
            'status' => 'success',
            'cohorts' => $cohorts,
        ]);
    }

    /**
     * Create a new cohort manually.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'type' => 'nullable|in:study,project,support',
            'max_members' => 'nullable|integer|min:2|max:20',
        ]);

        $user = Auth::user();
        $course = Course::findOrFail($validated['course_id']);

        $cohort = DB::transaction(function () use ($course, $user, $validated) {
            $cohort = Cohort::create([
                'course_id' => $course->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'type' => $validated['type'] ?? Cohort::TYPE_STUDY,
                'max_members' => $validated['max_members'] ?? 6,
                'status' => 'active',
            ]);

            $cohort->addMember($user, CohortMember::ROLE_OWNER);

            return $cohort;
        });

        return response()->json([
            'status' => 'success',
            'cohort' => $cohort->load('members.user'),
            'message' => 'Cohort created successfully',
        ], 201);
    }

    /**
     * Join an existing cohort.
     */
    public function join(Cohort $cohort): JsonResponse
    {
        $user = Auth::user();

        if ($cohort->hasMember($user->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are already a member of this cohort',
            ], 400);
        }

        if ($cohort->isFull()) {
            return response()->json([
                'status' => 'error',
                'message' => 'This cohort is full',
            ], 400);
        }

        $cohort->addMember($user);

        return response()->json([
            'status' => 'success',
            'message' => 'You have joined the cohort',
        ]);
    }

    /**
     * Leave a cohort.
     */
    public function leave(Cohort $cohort): JsonResponse
    {
        $user = Auth::user();

        if (!$cohort->hasMember($user->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not a member of this cohort',
            ], 400);
        }

        if ($cohort->isOwner($user->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Owners cannot leave. Transfer ownership first.',
            ], 400);
        }

        $cohort->removeMember($user);

        return response()->json([
            'status' => 'success',
            'message' => 'You have left the cohort',
        ]);
    }

    /**
     * Get AI-suggested study partners.
     */
    public function suggestPartners(Course $course): JsonResponse
    {
        $user = Auth::user();

        $matches = $this->matchingService->findStudyPartners($user, $course, 5);

        $suggestions = array_map(function ($match) {
            return [
                'user' => [
                    'id' => $match['user']->id,
                    'name' => $match['user']->name,
                ],
                'compatibility_score' => $match['compatibility_score'],
                'reasons' => $match['reasons'],
                'match_data' => $match['match_data'],
            ];
        }, $matches);

        return response()->json([
            'status' => 'success',
            'suggestions' => $suggestions,
            'message' => count($suggestions) > 0
                ? 'Found ' . count($suggestions) . ' potential study partners'
                : 'No matching study partners found yet. Keep learning!',
        ]);
    }

    /**
     * Generate AI-suggested cohorts for a course.
     */
    public function generateSuggested(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'cohort_size' => 'nullable|integer|min:2|max:6',
        ]);

        $cohortSize = $validated['cohort_size'] ?? 4;

        $cohorts = $this->matchingService->generateSuggestedCohorts($course, $cohortSize);

        return response()->json([
            'status' => 'success',
            'created_count' => count($cohorts),
            'cohorts' => array_map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'member_count' => $c->memberCount(),
            ], $cohorts),
            'message' => 'Generated ' . count($cohorts) . ' AI-suggested study cohorts',
        ]);
    }

    /**
     * Get a specific cohort with details.
     */
    public function show(Cohort $cohort): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'cohort' => [
                'id' => $cohort->id,
                'name' => $cohort->name,
                'description' => $cohort->description,
                'type' => $cohort->type,
                'is_ai_suggested' => $cohort->is_ai_suggested,
                'match_criteria' => $cohort->match_criteria,
                'member_count' => $cohort->memberCount(),
                'max_members' => $cohort->max_members,
                'members' => $cohort->activeMembers()->with('user')->get()->map(fn($m) => [
                    'id' => $m->user->id,
                    'name' => $m->user->name,
                    'role' => $m->role,
                    'joined_at' => $m->joined_at->toIso8601String(),
                ]),
                'created_at' => $cohort->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Delete/archive a cohort.
     */
    public function destroy(Cohort $cohort): JsonResponse
    {
        $user = Auth::user();

        if (!$cohort->isOwner($user->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only the owner can delete this cohort',
            ], 403);
        }

        $cohort->update(['status' => 'disbanded']);

        return response()->json([
            'status' => 'success',
            'message' => 'Cohort has been disbanded',
        ]);
    }
}
