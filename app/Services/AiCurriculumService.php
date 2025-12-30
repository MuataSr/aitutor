<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiCurriculumService
{
    /**
     * The API endpoint (OpenAI-compatible).
     * Configure via .env: AI_API_BASE_URL
     * Examples:
     *   - OpenAI: https://api.openai.com/v1
     *   - Ollama: http://localhost:11434/v1
     *   - LM Studio: http://localhost:1234/v1
     *   - Gemini (via proxy): https://generativelanguage.googleapis.com/v1
     */
    protected string $baseUrl;

    /**
     * The API key for authentication.
     * Configure via .env: AI_API_KEY
     */
    protected string $apiKey;

    /**
     * The model to use.
     * Configure via .env: AI_MODEL (default: gpt-4o-mini)
     */
    protected string $model;

    /**
     * Maximum tokens for the response.
     */
    protected int $maxTokens;

    /**
     * Temperature for creative variation (0-2).
     */
    protected float $temperature;

    public function __construct()
    {
        $this->baseUrl = config('services.ai.base_url', rtrim(env('AI_API_BASE_URL', 'https://api.openai.com/v1'), '/'));
        $this->apiKey = config('services.ai.api_key', env('AI_API_KEY', ''));
        $this->model = config('services.ai.model', env('AI_MODEL', 'gpt-4o-mini'));
        $this->maxTokens = config('services.ai.max_tokens', env('AI_MAX_TOKENS', 2048));
        $this->temperature = config('services.ai.temperature', env('AI_TEMPERATURE', 0.7));
    }

    /**
     * Generic chat method for any AI interaction.
     * Use this for custom prompts in other services.
     *
     * @param string $systemPrompt The system instructions
     * @param string $userPrompt The user's question/request
     * @param float|null $temperature Optional temperature override
     * @return string The AI's response text
     */
    public function chat(string $systemPrompt, string $userPrompt, ?float $temperature = null): string
    {
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];

        $temp = $temperature ?? $this->temperature;
        $response = $this->callApiWithTemp($messages, $temp);

        return $response['choices'][0]['message']['content'] ?? '';
    }

    /**
     * Call the API with custom temperature.
     */
    protected function callApiWithTemp(array $messages, float $temperature): array
    {
        $baseUrl = rtrim($this->baseUrl, '/');
        if (str_ends_with($baseUrl, '/chat/completions')) {
            $endpoint = $baseUrl;
        } else {
            $endpoint = "{$baseUrl}/chat/completions";
        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => $this->maxTokens,
            'temperature' => $temperature,
        ];

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$this->apiKey}",
            'Content-Type' => 'application/json',
        ])->post($endpoint, $payload);

        if ($response->failed()) {
            throw new \Exception('AI API call failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Generate a curriculum outline from raw text.
     *
     * @param string $rawText The extracted text from the PDF/syllabus
     * @return array The generated curriculum structure
     *
     * @throws \Exception If the AI call fails
     */
    public function generateOutline(string $rawText): array
    {
        $prompt = $this->buildPrompt($rawText);

        $response = $this->callApi($prompt);

        return $this->parseResponse($response);
    }

    /**
     * Build the system and user prompt for curriculum generation.
     */
    protected function buildPrompt(string $text): array
    {
        $truncatedText = $this->truncateText($text, 8000);

        $systemPrompt = <<<SYSTEM
You are an expert instructional designer and curriculum architect. Your task is to analyze educational content and create well-structured course outlines that facilitate effective learning.

Analyze the provided text and create a comprehensive 4-week course curriculum. Each week should have:
- A clear, actionable title
- 3-5 specific topics that build progressively

Return ONLY valid JSON in this exact format:
{
    "title": "Course Title derived from content",
    "weeks": [
        {
            "title": "Week 1: [Specific Focus Area]",
            "topics": ["Topic 1", "Topic 2", "Topic 3", "Topic 4"]
        },
        {
            "title": "Week 2: [Specific Focus Area]",
            "topics": ["Topic 1", "Topic 2", "Topic 3", "Topic 4"]
    ],
    "duration": "X-X hours",
    "lessons": X
}
SYSTEM;

        $userPrompt = <<<USER
Analyze this educational content and create a 4-week course curriculum:

---
{$truncatedText}
---

Remember:
- Create progressive learning objectives (Week 1 foundations → Week 4 synthesis)
- Each week should have 3-5 topics
- Titles should be action-oriented and specific
- Return ONLY the JSON, no markdown formatting
USER;

        return [
            [
                'role' => 'system',
                'content' => $systemPrompt,
            ],
            [
                'role' => 'user',
                'content' => $userPrompt,
            ],
        ];
    }

    /**
     * Call the OpenAI-compatible API.
     */
    protected function callApi(array $messages): array
    {
        // Build endpoint - don't add /chat/completions if already in base URL
        $baseUrl = rtrim($this->baseUrl, '/');
        if (str_ends_with($baseUrl, '/chat/completions')) {
            $endpoint = $baseUrl;
        } else {
            $endpoint = "{$baseUrl}/chat/completions";
        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature,
            'response_format' => ['type' => 'json_object'],
        ];

        Log::info('AiCurriculumService: Calling AI API', [
            'model' => $this->model,
            'endpoint' => $endpoint,
        ]);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
            ->timeout(60)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            $error = $response->body();
            Log::error('AiCurriculumService: API call failed', [
                'status' => $response->status(),
                'error' => $error,
            ]);

            throw new \Exception("AI API call failed: {$response->status()} - {$error}");
        }

        $data = $response->json();

        Log::info('AiCurriculumService: API response received', [
            'model' => $this->model,
            'usage' => $data['usage'] ?? null,
        ]);

        return $data;
    }

    /**
     * Parse the API response into the curriculum structure.
     */
    protected function parseResponse(array $response): array
    {
        $content = $response['choices'][0]['message']['content'] ?? '';

        if (empty($content)) {
            throw new \Exception('Empty response from AI API');
        }

        // Parse the JSON content
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AiCurriculumService: Failed to parse JSON, attempting cleanup', [
                'content' => substr($content, 0, 200),
            ]);

            // Try to extract JSON from markdown code blocks
            $content = preg_replace('/```json\s*/', '', $content);
            $content = preg_replace('/```\s*/', '', $content);
            $content = trim($content);

            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Failed to parse AI response as JSON: ' . json_last_error_msg());
            }
        }

        // Normalize and enrich the data
        return $this->normalizeCurriculum($data);
    }

    /**
     * Normalize the curriculum data and add metadata.
     */
    protected function normalizeCurriculum(array $data): array
    {
        $weeks = [];

        foreach (($data['weeks'] ?? []) as $index => $week) {
            $weekNumber = $index + 1;

            $weeks[] = [
                'id' => $weekNumber,
                'number' => $weekNumber,
                'title' => $week['title'] ?? "Week {$weekNumber}: Course Content",
                'topics' => array_values($week['topics'] ?? ['Topic 1', 'Topic 2', 'Topic 3']),
                'duration' => $data['duration'] ?? $this->randomDuration(),
                'lessons' => $data['lessons'] ?? rand(4, 6),
                'type' => 'ai_generated',
            ];
        }

        // Ensure we have at least 4 weeks
        while (count($weeks) < 4) {
            $weekNumber = count($weeks) + 1;
            $weeks[] = [
                'id' => $weekNumber,
                'number' => $weekNumber,
                'title' => "Week {$weekNumber}: Additional Topics",
                'topics' => ['Topic A', 'Topic B', 'Topic C'],
                'duration' => $this->randomDuration(),
                'lessons' => rand(4, 6),
                'type' => 'ai_generated',
            ];
        }

        return [
            'title' => $data['title'] ?? 'Course Outline',
            'weeks' => $weeks,
        ];
    }

    /**
     * Truncate text to a maximum length while preserving word boundaries.
     */
    protected function truncateText(string $text, int $maxLength): string
    {
        if (strlen($text) <= $maxLength) {
            return $text;
        }

        $truncated = substr($text, 0, $maxLength);
        $lastSpace = strrpos($truncated, ' ');

        if ($lastSpace !== false && $lastSpace > $maxLength * 0.8) {
            $truncated = substr($truncated, 0, $lastSpace);
        }

        return $truncated . '...';
    }

    /**
     * Generate a random duration string.
     */
    protected function randomDuration(): string
    {
        $hours = rand(4, 10);
        return $hours . ' hour' . ($hours > 1 ? 's' : '');
    }

    /**
     * Generate quiz questions from a prompt.
     *
     * @param string $prompt The quiz generation prompt
     * @param int $count Number of questions to generate
     * @return array The generated questions
     */
    public function generateQuiz(string $prompt, int $count = 10): array
    {
        $messages = $this->buildQuizPrompt($prompt, $count);

        $response = $this->callApi($messages);

        return $this->parseQuizResponse($response);
    }

    /**
     * Build the prompt for quiz generation.
     */
    protected function buildQuizPrompt(string $topic, int $count): array
    {
        $systemPrompt = <<<SYSTEM
You are an expert educator and assessment designer. Your task is to create high-quality quiz questions that effectively test student understanding.

Create {$count} quiz questions about: {$topic}

For each question, provide:
1. type: "multiple_choice", "true_false", or "short_answer"
2. question_text: Clear, unambiguous question
3. For multiple_choice: options array with label (A, B, C, D), text, and is_correct (boolean)
4. correct_answer: The letter (A, B, C, D) or the answer text for short_answer
5. explanation: A detailed explanation of WHY this is the correct answer
6. points: 1

Return ONLY valid JSON in this format:
{
    "questions": [
        {
            "type": "multiple_choice",
            "question_text": "What is...?",
            "options": [
                {"label": "A", "text": "Option 1", "is_correct": true},
                {"label": "B", "text": "Option 2", "is_correct": false}
            ],
            "correct_answer": "A",
            "explanation": "The correct answer is A because...",
            "points": 1
        }
    ]
}
SYSTEM;

        $userPrompt = <<<USER
Generate {$count} quiz questions about: {$topic}

Ensure:
- Questions are clear and unambiguous
- Wrong answers are plausible (not obviously wrong)
- Explanations teach the student WHY the answer is correct
- Mix of difficulty levels
- Return ONLY the JSON, no markdown formatting
USER;

        return [
            [
                'role' => 'system',
                'content' => $systemPrompt,
            ],
            [
                'role' => 'user',
                'content' => $userPrompt,
            ],
        ];
    }

    /**
     * Parse the quiz API response.
     */
    protected function parseQuizResponse(array $response): array
    {
        $content = $response['choices'][0]['message']['content'] ?? '';

        if (empty($content)) {
            throw new \Exception('Empty response from AI API');
        }

        // Parse the JSON content
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AiCurriculumService: Failed to parse quiz JSON, attempting cleanup', [
                'content' => substr($content, 0, 200),
            ]);

            // Try to extract JSON from markdown code blocks
            $content = preg_replace('/```json\s*/', '', $content);
            $content = preg_replace('/```\s*/', '', $content);
            $content = trim($content);

            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Failed to parse quiz response as JSON: ' . json_last_error_msg());
            }
        }

        // Return the questions array
        return $data['questions'] ?? $data;
    }

    // ==================== THE ORACLE: AI GRADEBOOK METHODS ====================

    /**
     * Analyze student risk and generate prediction.
     *
     * @param array $studentData Student performance data
     * @return array Risk prediction with score, factors, outcome, confidence
     */
    public function analyzeStudentRisk(array $studentData): array
    {
        $messages = $this->buildRiskAnalysisPrompt($studentData);
        $response = $this->callApi($messages);
        $content = $response['choices'][0]['message']['content'] ?? '';

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AiCurriculumService: Failed to parse risk analysis JSON', [
                'content' => substr($content, 0, 200),
            ]);

            // Fallback to heuristic-based analysis
            return $this->fallbackRiskAnalysis($studentData);
        }

        return [
            'risk_score' => $data['risk_score'] ?? 50,
            'risk_factors' => $data['risk_factors'] ?? [],
            'outcome' => $data['predicted_outcome'] ?? 'uncertain',
            'confidence' => $data['confidence_level'] ?? 0.50,
            'days_until_risk' => $data['days_until_risk'] ?? null,
        ];
    }

    /**
     * Build the prompt for risk analysis.
     */
    protected function buildRiskAnalysisPrompt(array $studentData): array
    {
        $studentJson = json_encode($studentData, JSON_PRETTY_PRINT);

        $systemPrompt = <<<SYSTEM
You are an educational AI analyst specializing in early intervention for at-risk students. Your task is to analyze student performance data and predict the likelihood of a student failing or struggling in a course.

Analyze the following student data and return ONLY valid JSON:

{
    "risk_score": 0-100 (100 = highest risk of failing),
    "risk_factors": ["factor1", "factor2", ...],
    "predicted_outcome": "pass", "fail", or "uncertain",
    "confidence_level": 0.00-1.00,
    "days_until_risk": number of days until likely failure (if predictable)
}

Consider these risk indicators:
- Declining grade trend
- Low current grade (<70%)
- Low lesson completion (<50%)
- Missed recent assessments
- Inconsistent performance
- Time since last activity

Return ONLY the JSON, no markdown formatting.
SYSTEM;

        $userPrompt = <<<USER
Analyze this student for at-risk behavior:

{$studentJson}

Consider the grade trend, completion rate, assessment performance, and recent activity level. Identify specific risk factors and predict the outcome.
USER;

        return [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];
    }

    /**
     * Fallback heuristic-based risk analysis when AI fails.
     */
    protected function fallbackRiskAnalysis(array $studentData): array
    {
        $grade = $studentData['current_grade'] ?? null;
        $completion = $studentData['completion_percentage'] ?? 0;
        $trend = $studentData['trend_direction'] ?? 'stable';
        $attempts = $studentData['assessment_attempts'] ?? [];

        $riskScore = 0;
        $riskFactors = [];

        // Low grade
        if ($grade !== null && $grade < 60) {
            $riskScore += 40;
            $riskFactors[] = 'critical_grade';
        } elseif ($grade !== null && $grade < 70) {
            $riskScore += 25;
            $riskFactors[] = 'low_grade';
        } elseif ($grade !== null && $grade < 80) {
            $riskScore += 10;
            $riskFactors[] = 'below_average_grade';
        }

        // Low completion
        if ($completion < 25) {
            $riskScore += 30;
            $riskFactors[] = 'minimal_progress';
        } elseif ($completion < 50) {
            $riskScore += 15;
            $riskFactors[] = 'low_completion';
        }

        // Declining trend
        if ($trend === 'declining') {
            $riskScore += 20;
            $riskFactors[] = 'declining_performance';
        }

        // No recent attempts
        if (empty($attempts) || (count($attempts) < 2 && $completion < 30)) {
            $riskScore += 15;
            $riskFactors[] = 'low_engagement';
        }

        // Determine outcome
        $outcome = 'uncertain';
        if ($riskScore >= 70) {
            $outcome = 'fail';
        } elseif ($riskScore >= 40) {
            $outcome = 'uncertain';
        } else {
            $outcome = 'pass';
        }

        return [
            'risk_score' => min(100, $riskScore),
            'risk_factors' => $riskFactors,
            'outcome' => $outcome,
            'confidence' => 0.50,
            'days_until_risk' => $riskScore >= 60 ? 14 : null,
        ];
    }

    /**
     * Generate intervention recommendation for at-risk student.
     *
     * @param array $studentData Student performance data
     * @param array $riskPrediction Current risk prediction
     * @return array Intervention with recommendation, rationale, category
     */
    public function generateIntervention(array $studentData, array $riskPrediction = []): array
    {
        $messages = $this->buildInterventionPrompt($studentData, $riskPrediction);
        $response = $this->callApi($messages);
        $content = $response['choices'][0]['message']['content'] ?? '';

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AiCurriculumService: Failed to parse intervention JSON', [
                'content' => substr($content, 0, 200),
            ]);

            return $this->fallbackIntervention($studentData, $riskPrediction);
        }

        return [
            'recommendation' => $data['recommendation'] ?? 'Schedule a one-on-one meeting with the student.',
            'rationale' => $data['rationale'] ?? 'Based on the student\'s performance patterns.',
            'category' => $data['category'] ?? 'general',
        ];
    }

    /**
     * Build the prompt for intervention generation.
     */
    protected function buildInterventionPrompt(array $studentData, array $riskPrediction): array
    {
        $studentJson = json_encode($studentData, JSON_PRETTY_PRINT);
        $riskJson = json_encode($riskPrediction, JSON_PRETTY_PRINT);

        $systemPrompt = <<<SYSTEM
You are an educational intervention specialist. Your task is to create personalized, actionable recommendations to help at-risk students succeed.

Return ONLY valid JSON in this format:
{
    "recommendation": "Specific, actionable recommendation",
    "rationale": "Why this intervention would help this student",
    "category": "academic", "engagement", "attendance", "wellness", or "general"
}

Make recommendations that are:
- Specific and actionable
- Personalized to the student's situation
- Encouraging and supportive
- Practical for an instructor to implement

Return ONLY the JSON, no markdown formatting.
SYSTEM;

        $userPrompt = <<<USER
Generate an intervention recommendation for this student:

Student Data:
{$studentJson}

Risk Analysis:
{$riskJson}

What specific action would you recommend to help this student succeed?
USER;

        return [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];
    }

    /**
     * Fallback intervention when AI fails.
     */
    protected function fallbackIntervention(array $studentData, array $riskPrediction = []): array
    {
        $grade = $studentData['current_grade'] ?? null;
        $completion = $studentData['completion_percentage'] ?? 0;
        $trend = $studentData['trend_direction'] ?? 'stable';

        if ($grade !== null && $grade < 60) {
            return [
                'recommendation' => 'Schedule a one-on-one meeting to discuss academic support options and create an improvement plan.',
                'rationale' => 'The student is currently performing below passing threshold and may need additional support.',
                'category' => 'academic',
            ];
        }

        if ($completion < 30) {
            return [
                'recommendation' => 'Send a personalized check-in message encouraging the student to resume course activities.',
                'rationale' => 'The student has made minimal progress in the course and may be disengaged.',
                'category' => 'engagement',
            ];
        }

        if ($trend === 'declining') {
            return [
                'recommendation' => 'Review recent assignments with the student to identify specific areas of difficulty.',
                'rationale' => 'The student\'s performance is trending downward and early intervention may prevent further decline.',
                'category' => 'academic',
            ];
        }

        return [
            'recommendation' => 'Continue monitoring progress and offer office hours for additional support.',
            'rationale' => 'General monitoring to ensure the student stays on track.',
            'category' => 'general',
        ];
    }

    /**
     * Test the API connection.
     */
    public function testConnection(): array
    {
        try {
            $testPrompt = [
                [
                    'role' => 'system',
                    'content' => 'You are a helpful assistant.',
                ],
                [
                    'role' => 'user',
                    'content' => 'Say "Hello" if you can hear me.',
                ],
            ];

            $response = $this->callApi($testPrompt);

            return [
                'success' => true,
                'message' => 'API connection successful',
                'model' => $this->model,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'model' => $this->model,
            ];
        }
    }
}
