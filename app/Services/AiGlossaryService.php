<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Course;
use App\Models\GlossaryTerm;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AiGlossaryService
{
    protected AiCurriculumService $aiService;

    public function __construct(AiCurriculumService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Enrich a lesson with AI-generated glossary terms.
     * Identifies complex terms and creates definitions with contextual usage.
     */
    public function enrichLesson(Content $lesson): array
    {
        $terms = [];

        try {
            // Get AI to identify and define complex terms
            $response = $this->aiService->chat(
                $this->buildSystemPrompt(),
                $this->buildTermIdentificationPrompt($lesson->content),
                0.3
            );

            $glossaryData = $this->parseGlossaryResponse($response);

            // Store each term in the database
            foreach ($glossaryData as $index => $termData) {
                $term = $this->createTerm($lesson, $termData, $index);
                $terms[] = $term;
            }

            Log::info("Generated " . count($terms) . " glossary terms for lesson {$lesson->id}");

        } catch (\Exception $e) {
            Log::error("Failed to generate glossary terms for lesson {$lesson->id}: " . $e->getMessage());
        }

        return $terms;
    }

    /**
     * Enrich multiple lessons in a course.
     */
    public function enrichCourseLessons(Course $course): int
    {
        $lessons = $course->contents()->where('type', 'lesson')->get();
        $totalTerms = 0;

        foreach ($lessons as $lesson) {
            $terms = $this->enrichLesson($lesson);
            $totalTerms += count($terms);
        }

        return $totalTerms;
    }

    /**
     * Generate a definition for a single term in a specific context.
     */
    public function defineTerm(string $term, string $context): array
    {
        $response = $this->aiService->chat(
            $this->buildSystemPrompt(),
            $this->buildSingleDefinitionPrompt($term, $context),
            0.3
        );

        return $this->parseDefinitionResponse($response, $term);
    }

    /**
     * Get or create a glossary term for a course (not lesson-specific).
     */
    public function getOrCreateCourseTerm(Course $course, string $term, string $definition): GlossaryTerm
    {
        return GlossaryTerm::firstOrCreate(
            [
                'course_id' => $course->id,
                'term' => $term,
            ],
            [
                'definition' => $definition,
                'contextual_usage' => null,
                'difficulty_score' => 5,
            ]
        );
    }

    /**
     * Delete all glossary terms for a lesson and regenerate.
     */
    public function regenerateLessonTerms(Content $lesson): array
    {
        // Delete existing terms for this lesson
        GlossaryTerm::where('content_id', $lesson->id)->delete();

        // Generate new terms
        return $this->enrichLesson($lesson);
    }

    // ==================== PRIVATE HELPERS ====================

    /**
     * Build the system prompt for glossary generation.
     */
    protected function buildSystemPrompt(): string
    {
        return <<<SYSTEM
You are an expert educational content analyst specializing in identifying and explaining complex terminology. Your task is to help students understand difficult words and concepts in their learning materials.

For each term you identify:
1. Provide a clear, concise definition (1-2 sentences, student-friendly language)
2. Explain specifically how the term is used in the given context (NOT a generic dictionary definition)
3. Be accurate and educational

Return your response as valid JSON that can be parsed programmatically.
SYSTEM;
    }

    /**
     * Build the prompt for term identification.
     */
    protected function buildTermIdentificationPrompt(string $content): string
    {
        return <<<PROMPT
Analyze the following text and identify the top 5-7 most difficult, technical, or domain-specific terms that a student might need help understanding.

For each term, provide:
1. The exact term as it appears in the text
2. A clear, concise definition (1-2 sentences)
3. How this term is specifically used in THIS context (not just a dictionary definition)

Text:
{$content}

Return your response as a valid JSON array with this structure:
[
  {
    "term": "exact term from text",
    "definition": "clear definition",
    "contextual_usage": "how it's used in this text"
  }
]

Only return the JSON, no additional text.
PROMPT;
    }

    /**
     * Build the prompt for a single term definition.
     */
    protected function buildSingleDefinitionPrompt(string $term, string $context): string
    {
        return <<<PROMPT
Define the term "{$term}" based on this context:

Context:
{$context}

Provide a response in this JSON format:
{
  "term": "{$term}",
  "definition": "clear definition",
  "contextual_usage": "how it's used in this specific context",
  "difficulty_score": 1-10 (how difficult is this term for students)
}

Only return valid JSON.
PROMPT;
    }

    /**
     * Parse the AI response into structured data.
     */
    protected function parseGlossaryResponse(string $response): array
    {
        // Clean up the response - remove markdown code blocks if present
        $cleaned = trim($response);
        $cleaned = preg_replace('/^```json\s*/', '', $cleaned);
        $cleaned = preg_replace('/\s*```$/', '', $cleaned);

        $data = json_decode($cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('Failed to parse glossary response', ['error' => json_last_error_msg()]);
            return [];
        }

        return $data;
    }

    /**
     * Parse a single term definition response.
     */
    protected function parseDefinitionResponse(string $response, string $expectedTerm): array
    {
        $cleaned = trim($response);
        $cleaned = preg_replace('/^```json\s*/', '', $cleaned);
        $cleaned = preg_replace('/\s*```$/', '', $cleaned);

        $data = json_decode($cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Fallback to simple format
            return [
                'term' => $expectedTerm,
                'definition' => $response,
                'contextual_usage' => null,
                'difficulty_score' => 5,
            ];
        }

        return $data;
    }

    /**
     * Create a GlossaryTerm in the database.
     */
    protected function createTerm(Content $lesson, array $data, int $index): GlossaryTerm
    {
        return GlossaryTerm::create([
            'course_id' => $lesson->course_id,
            'content_id' => $lesson->id,
            'term' => $data['term'],
            'definition' => $data['definition'],
            'contextual_usage' => $data['contextual_usage'] ?? null,
            'difficulty_score' => $this->calculateDifficulty($data),
            'position_index' => $index,
        ]);
    }

    /**
     * Calculate a difficulty score for a term based on its characteristics.
     */
    protected function calculateDifficulty(array $termData): int
    {
        // Simple heuristic: longer definitions and more complex terms suggest higher difficulty
        $score = 5; // Base score

        // Length-based adjustment
        $definitionLength = strlen($termData['definition'] ?? '');
        if ($definitionLength > 200) $score += 2;
        elseif ($definitionLength > 100) $score += 1;

        // Check for complex word indicators in the term itself
        $term = strtolower($termData['term'] ?? '');
        $complexIndicators = ['existential', 'phenomenon', 'paradigm', 'juxtaposition', 'dialectic', 'heuristic', 'epistemology'];

        foreach ($complexIndicators as $indicator) {
            if (str_contains($term, $indicator)) {
                $score += 2;
                break;
            }
        }

        return min(10, max(1, $score));
    }
}
