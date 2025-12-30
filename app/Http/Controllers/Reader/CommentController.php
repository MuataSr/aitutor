<?php

namespace App\Http\Controllers\Reader;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    /**
     * Get all comments for a specific content/lesson.
     */
    public function index($contentId)
    {
        $content = Content::findOrFail($contentId);

        // Get top-level comments with their replies (2 levels deep)
        $comments = Comment::where('content_id', $contentId)
            ->whereNull('parent_id')
            ->with([
                'user:id,name',
                'replies.user:id,name',
                'replies.replies.user:id,name',
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        // Also get anchored comments (those with highlighted_text) for the ghost highlights
        $anchoredComments = Comment::where('content_id', $contentId)
            ->whereNotNull('highlighted_text')
            ->whereNull('parent_id')
            ->with('user:id,name')
            ->select('id', 'user_id', 'content_id', 'highlighted_text', 'range_start', 'range_end', 'created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'comments' => $comments,
            'anchored_comments' => $anchoredComments,
            'total_count' => $comments->count() + $comments->sum(fn($c) => $c->replies->count()),
        ]);
    }

    /**
     * Store a new comment.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:2000',
            'content_id' => 'required|exists:contents,id',
            'parent_id' => 'nullable|exists:comments,id',
            'highlighted_text' => 'nullable|string|max:500',
            'range_start' => 'nullable|integer',
            'range_end' => 'nullable|integer',
        ]);

        // For now, use a default user if not authenticated
        // In production, this would use Auth::id()
        $userId = Auth::id() ?? 1;

        try {
            $comment = Comment::create([
                'user_id' => $userId,
                'content_id' => $validated['content_id'],
                'parent_id' => $validated['parent_id'] ?? null,
                'body' => $validated['body'],
                'highlighted_text' => $validated['highlighted_text'] ?? null,
                'range_start' => $validated['range_start'] ?? null,
                'range_end' => $validated['range_end'] ?? null,
                'is_ai' => false,
            ]);

            // Load relationships for the response
            $comment->load('user:id,name');

            // TODO: Future Hook - Trigger Socratic AI Agent here
            // When a student posts a question, the AI could respond with a Socratic follow-up
            // Log::info('CommentController: New student comment - potential Socratic AI trigger', [
            //     'comment_id' => $comment->id,
            //     'content_id' => $comment->content_id,
            // ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Comment added successfully',
                'comment' => $comment,
            ], 201);
        } catch (\Exception $e) {
            Log::error('CommentController: Failed to create comment', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add comment. Please try again.',
            ], 500);
        }
    }

    /**
     * Delete a comment.
     */
    public function destroy(Request $request, $commentId)
    {
        $comment = Comment::findOrFail($commentId);

        // Check ownership (in production, add proper authorization)
        // $this->authorize('delete', $comment);

        try {
            // Delete replies first (cascade would handle this with proper DB setup)
            $comment->replies()->delete();
            $comment->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Comment deleted',
            ]);
        } catch (\Exception $e) {
            Log::error('CommentController: Failed to delete comment', [
                'comment_id' => $commentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete comment.',
            ], 500);
        }
    }
}
