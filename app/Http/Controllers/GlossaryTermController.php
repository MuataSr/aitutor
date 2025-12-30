<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Course;
use App\Models\GlossaryTerm;
use App\Services\AiGlossaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlossaryTermController extends Controller
{
    protected AiGlossaryService $glossaryService;

    public function __construct(AiGlossaryService $glossaryService)
    {
        $this->glossaryService = $glossaryService;
    }

    /**
     * Get all glossary terms for a course.
     */
    public function forCourse(Request $request, Course $course): JsonResponse
    {
        $terms = GlossaryTerm::forCourse($course->id)
            ->byDifficulty()
            ->get();

        return response()->json([
            'status' => 'success',
            'terms' => $terms,
            'count' => $terms->count(),
        ]);
    }

    /**
     * Get glossary terms for a specific lesson.
     */
    public function forContent(Request $request, Content $content): JsonResponse
    {
        // Get lesson-specific terms + course-wide terms
        $terms = GlossaryTerm::forCourseWithContext($content->course_id, $content->id)
            ->byDifficulty()
            ->get();

        return response()->json([
            'status' => 'success',
            'terms' => $terms,
            'count' => $terms->count(),
        ]);
    }

    /**
     * Generate glossary terms for a lesson using AI.
     */
    public function generateForContent(Request $request, Content $content): JsonResponse
    {
        $validated = $request->validate([
            'regenerate' => 'boolean|default:false',
        ]);

        if ($validated['regenerate']) {
            $terms = $this->glossaryService->regenerateLessonTerms($content);
        } else {
            // Check if terms already exist
            $existing = GlossaryTerm::forContent($content->id)->count();
            if ($existing > 0) {
                return response()->json([
                    'status' => 'info',
                    'message' => 'Glossary terms already exist for this lesson',
                    'terms' => $existing,
                ]);
            }
            $terms = $this->glossaryService->enrichLesson($content);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Glossary terms generated successfully',
            'terms_count' => count($terms),
            'terms' => $terms,
        ]);
    }

    /**
     * Add a manual glossary term.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'content_id' => 'nullable|exists:contents,id',
            'term' => 'required|string|max:255',
            'definition' => 'required|string',
            'contextual_usage' => 'nullable|string',
            'difficulty_score' => 'integer|min:1|max:10',
        ]);

        $term = GlossaryTerm::create($validated);

        return response()->json([
            'status' => 'success',
            'term' => $term,
        ], 201);
    }

    /**
     * Update a glossary term.
     */
    public function update(Request $request, GlossaryTerm $glossaryTerm): JsonResponse
    {
        $validated = $request->validate([
            'term' => 'sometimes|string|max:255',
            'definition' => 'sometimes|string',
            'contextual_usage' => 'nullable|string',
            'difficulty_score' => 'integer|min:1|max:10',
        ]);

        $glossaryTerm->update($validated);

        return response()->json([
            'status' => 'success',
            'term' => $glossaryTerm,
        ]);
    }

    /**
     * Delete a glossary term.
     */
    public function destroy(GlossaryTerm $glossaryTerm): JsonResponse
    {
        $glossaryTerm->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Glossary term deleted',
        ]);
    }

    /**
     * Get a single glossary term.
     */
    public function show(GlossaryTerm $glossaryTerm): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'term' => $glossaryTerm,
        ]);
    }

    /**
     * Search glossary terms.
     */
    public function search(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $terms = GlossaryTerm::forCourse($course->id)
            ->search($validated['q'])
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'terms' => $terms,
        ]);
    }
}
