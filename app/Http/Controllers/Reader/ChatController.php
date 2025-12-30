<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\AiChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    protected AiChatService $chatService;

    public function __construct(AiChatService $chatService)
    {
        $this->chatService = $chatService;
    }

    /**
     * Handle chat messages from the AI Marginalia.
     */
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'context' => 'nullable|string', // Selected text context
            'history' => 'nullable|array',  // Chat history for context
        ]);

        $message = $request->input('message');
        $context = $request->input('context', '');
        $history = $request->input('history', []);

        try {
            $response = $this->chatService->sendMessage($message, $context, $history);

            return response()->json([
                'status' => 'success',
                'reply' => $response['reply'],
                'usage' => $response['usage'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('ChatController: Chat failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Sorry, I had trouble responding. Please try again.',
            ], 500);
        }
    }

    /**
     * Generate AI content for a lesson.
     */
    public function generateLesson(Request $request)
    {
        $request->validate([
            'lesson_id' => 'required|exists:contents,id',
        ]);

        $lessonId = $request->input('lesson_id');
        $lesson = Content::with('course', 'parent')->findOrFail($lessonId);

        // Only generate for lessons
        if ($lesson->type !== 'lesson') {
            return response()->json([
                'status' => 'error',
                'message' => 'Content generation is only available for lessons.',
            ], 400);
        }

        try {
            Log::info('ChatController: Generating lesson content', [
                'lesson_id' => $lessonId,
                'lesson_title' => $lesson->title,
            ]);

            // Get module title if available
            $moduleTitle = $lesson->parent ? $lesson->parent->title : '';

            // Generate content
            $content = $this->chatService->generateLessonContent(
                $lesson->title,
                $lesson->course->title,
                $moduleTitle
            );

            // Update lesson with generated content
            $settings = $lesson->settings ?? [];
            unset($settings['ai_pending']);

            $lesson->update([
                'content' => $content,
                'settings' => $settings,
            ]);

            Log::info('ChatController: Lesson content generated successfully', [
                'lesson_id' => $lessonId,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Lesson content generated successfully!',
                'lesson' => $lesson->fresh(),
            ]);
        } catch (\Exception $e) {
            Log::error('ChatController: Lesson generation failed', [
                'lesson_id' => $lessonId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to generate lesson content. Please try again.',
            ], 500);
        }
    }
}
