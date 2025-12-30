<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiChatService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $model;
    protected int $maxTokens;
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
     * Send a chat message and get a response.
     */
    public function sendMessage(string $message, string $context = '', array $history = []): array
    {
        $messages = $this->buildMessages($message, $context, $history);

        $response = $this->callApi($messages);

        return [
            'reply' => $response['choices'][0]['message']['content'] ?? 'Sorry, I could not generate a response.',
            'usage' => $response['usage'] ?? null,
        ];
    }

    /**
     * Build the messages array with system prompt, history, and user message.
     */
    protected function buildMessages(string $message, string $context, array $history): array
    {
        $messages = [];

        // System prompt
        $systemContent = <<<SYSTEM
You are an intelligent AI tutor helping students understand academic text. You are helpful, patient, and explain concepts clearly.

Your role:
- Answer questions about the selected text
- Provide explanations in plain language
- Give examples to illustrate concepts
- Help students connect ideas
- Be encouraging and supportive

Keep your responses focused and educational. Use formatting (bullet points, bold text) when it helps clarity.
SYSTEM;

        $messages[] = ['role' => 'system', 'content' => $systemContent];

        // Add context if available
        if (!empty($context)) {
            $messages[] = [
                'role' => 'system',
                'content' => "Context from the text the student selected:\n\n{$context}",
            ];
        }

        // Add chat history (limit to last 10 messages to save tokens)
        foreach (array_slice($history, -10) as $msg) {
            $messages[] = [
                'role' => $msg['role'] ?? 'user',
                'content' => $msg['content'] ?? '',
            ];
        }

        // Add user message
        $messages[] = ['role' => 'user', 'content' => $message];

        return $messages;
    }

    /**
     * Call the OpenAI-compatible API.
     */
    protected function callApi(array $messages, int $maxTokens = null): array
    {
        $endpoint = $this->baseUrl;

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => $maxTokens ?? $this->maxTokens,
            'temperature' => $this->temperature,
        ];

        Log::info('AiChatService: Sending message', [
            'model' => $this->model,
            'message_count' => count($messages),
        ]);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
            ->timeout(120)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            $error = $response->body();
            Log::error('AiChatService: API call failed', [
                'status' => $response->status(),
                'error' => $error,
            ]);

            throw new \Exception("AI API call failed: {$response->status()}");
        }

        return $response->json();
    }

    /**
     * Generate detailed lesson content for a specific lesson.
     */
    public function generateLessonContent(string $lessonTitle, string $courseTitle, string $moduleTitle = ''): string
    {
        $messages = [];

        // System prompt for lesson generation
        $systemContent = <<<SYSTEM
You are an expert educational content creator. Your task is to generate comprehensive, well-structured lesson content for online learning.

Requirements:
- Write in clear, accessible English suitable for adult learners
- Use markdown formatting with headers, lists, and emphasis
- Include specific examples and practical applications
- Structure content with:
  - Learning objectives at the start
  - 3-5 main sections with detailed explanations
  - Examples and case studies where relevant
  - A summary or key takeaways section
- Aim for thorough coverage of the topic (1500-3000 words)
- Do NOT include exercises, quizzes, or homework assignments
- Do NOT include URLs or external resource links

Generate complete lesson content based on the topic provided.
SYSTEM;

        $messages[] = ['role' => 'system', 'content' => $systemContent];

        // User message with lesson context
        $userContent = "Generate a detailed lesson about: {$lessonTitle}\n\n";
        $userContent .= "Course: {$courseTitle}\n";
        if (!empty($moduleTitle)) {
            $userContent .= "Module/Week: {$moduleTitle}\n";
        }
        $userContent .= "\nPlease generate comprehensive lesson content covering this topic.";

        $messages[] = ['role' => 'user', 'content' => $userContent];

        Log::info('AiChatService: Generating lesson content', [
            'lesson' => $lessonTitle,
            'course' => $courseTitle,
        ]);

        // Use higher token limit for detailed lesson content
        $response = $this->callApi($messages, 8000);

        return $response['choices'][0]['message']['content'] ?? 'Failed to generate lesson content.';
    }
}
