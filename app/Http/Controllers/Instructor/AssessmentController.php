<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Services\AiCurriculumService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AssessmentController extends Controller
{
    protected AiCurriculumService $aiService;

    public function __construct(AiCurriculumService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Generate an AI quiz based on the user's prompt.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'prompt' => 'required|string',
            'settings' => 'nullable|array',
        ]);

        $settings = $validated['settings'] ?? [];
        $questionCount = $settings['questionCount'] ?? 10;
        $difficulty = $settings['difficulty'] ?? 'medium';
        $type = $settings['type'] ?? 'quiz';

        Log::info('AssessmentController: Starting quiz generation', [
            'prompt' => $validated['prompt'],
            'count' => $questionCount,
            'difficulty' => $difficulty,
        ]);

        // Generate questions using AI - pass topic and count, service handles the prompt
        $questions = [];
        $aiSuccess = false;

        try {
            $questions = $this->aiService->generateQuiz(
                $validated['prompt'],
                $questionCount
            );

            Log::info('AssessmentController: AI quiz generation successful', [
                'question_count' => count($questions),
            ]);

            $aiSuccess = true;
        } catch (\Exception $e) {
            Log::error('AssessmentController: AI quiz generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return error to frontend so user knows AI failed
            return response()->json([
                'status' => 'error',
                'message' => 'AI quiz generation failed: ' . $e->getMessage(),
            ], 500);
        }

        // Build the assessment structure
        $assessment = [
            'title' => $this->generateQuizTitle($validated['prompt'], $type),
            'description' => "Quiz covering: " . substr($validated['prompt'], 0, 150) . "...",
            'type' => $type,
            'settings' => [
                'question_count' => $questionCount,
                'difficulty' => $difficulty,
                'generated_at' => now()->toIso8601String(),
                'ai_generated' => $aiSuccess,
            ],
            'generation_prompt' => $validated['prompt'],
            'questions' => $questions,
        ];

        return response()->json([
            'status' => 'success',
            'assessment' => $assessment,
        ]);
    }

    /**
     * Store the generated assessment to the database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'assessment' => 'required|array',
            'assessment.title' => 'required|string|max:255',
            'assessment.description' => 'nullable|string',
            'assessment.type' => 'required|string|in:quiz,exam,practice',
            'assessment.settings' => 'nullable|array',
            'assessment.generation_prompt' => 'nullable|string',
            'assessment.questions' => 'required|array|min:1',
            'assessment.questions.*.question_text' => 'required|string',
            'assessment.questions.*.type' => 'required|string',
            'assessment.questions.*.correct_answer' => 'required|string',
            'assessment.questions.*.explanation' => 'nullable|string',
            'assessment.questions.*.points' => 'nullable|integer',
            'assessment.questions.*.options' => 'nullable|array',
        ]);

        $data = $validated['assessment'];

        // Create the assessment
        $assessment = Assessment::create([
            'course_id' => 1, // TODO: Associate with actual course when course selection is added
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'settings' => $data['settings'] ?? [],
            'generation_prompt' => $data['generation_prompt'] ?? null,
        ]);

        // Create the questions
        foreach ($data['questions'] as $index => $question) {
            AssessmentQuestion::create([
                'assessment_id' => $assessment->id,
                'type' => $question['type'],
                'question_text' => $question['question_text'],
                'options' => $question['options'] ?? null,
                'correct_answer' => $question['correct_answer'],
                'explanation' => $question['explanation'] ?? null,
                'points' => $question['points'] ?? 1,
                'order' => $index,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Quiz saved successfully!',
            'assessment_id' => $assessment->id,
        ]);
    }

    /**
     * Generate a quiz title from the prompt.
     */
    protected function generateQuizTitle(string $prompt, string $type): string
    {
        $baseTitle = ucfirst(trim(substr($prompt, 0, 50)));
        if (strlen($prompt) > 50) {
            $baseTitle .= '...';
        }

        return ucfirst($type) . ': ' . $baseTitle;
    }
}
