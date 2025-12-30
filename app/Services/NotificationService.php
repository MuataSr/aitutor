<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\Course;
use App\Models\Content;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Create a new notification.
     */
    public function create(array $data): Notification
    {
        $notification = Notification::create([
            'type' => $data['type'],
            'user_id' => $data['user_id'],
            'title' => $data['title'],
            'message' => $data['message'],
            'link' => $data['link'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);

        // Queue email for high-priority notifications
        if ($notification->shouldEmail()) {
            $this->queueEmail($notification);
        }

        Log::info("Notification created: {$notification->type} for user {$notification->user_id}");

        return $notification;
    }

    /**
     * Create a grade posted notification.
     */
    public function gradePosted(User $user, Course $course, float $score, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_GRADE_POSTED,
            'user_id' => $user->id,
            'title' => 'New Grade Posted',
            'message' => "You received a score of {$score}% in {$course->title}.",
            'link' => $link,
            'metadata' => [
                'course_id' => $course->id,
                'score' => $score,
            ],
        ]);
    }

    /**
     * Create a feedback received notification.
     */
    public function feedbackReceived(User $user, Course $course, string $feedback, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_FEEDBACK_RECEIVED,
            'user_id' => $user->id,
            'title' => 'Feedback Received',
            'message' => "New feedback in {$course->title}: " . substr($feedback, 0, 100) . '...',
            'link' => $link,
            'metadata' => [
                'course_id' => $course->id,
            ],
        ]);
    }

    /**
     * Create a course enrollment notification.
     */
    public function courseEnrolled(User $user, Course $course): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_COURSE_ENROLLED,
            'user_id' => $user->id,
            'title' => 'Enrolled in Course',
            'message' => "You have been enrolled in {$course->title}.",
            'link' => "/course/{$course->id}",
            'metadata' => [
                'course_id' => $course->id,
            ],
        ]);
    }

    /**
     * Create a content updated notification.
     */
    public function contentUpdated(User $user, Course $course, Content $lesson, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_CONTENT_UPDATED,
            'user_id' => $user->id,
            'title' => 'Content Updated',
            'message' => "New content available in {$course->title}: {$lesson->title}",
            'link' => $link,
            'metadata' => [
                'course_id' => $course->id,
                'content_id' => $lesson->id,
            ],
        ]);
    }

    /**
     * Create a deadline reminder notification.
     */
    public function deadlineReminder(User $user, Course $course, string $item, string $dueDate, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_DEADLINE_REMINDER,
            'user_id' => $user->id,
            'title' => 'Deadline Reminder',
            'message' => "{$item} in {$course->title} is due on {$dueDate}.",
            'link' => $link,
            'metadata' => [
                'course_id' => $course->id,
                'item' => $item,
                'due_date' => $dueDate,
            ],
        ]);
    }

    /**
     * Create a risk alert notification (for instructors).
     */
    public function riskAlert(User $instructor, User $student, Course $course, float $riskScore, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_RISK_ALERT,
            'user_id' => $instructor->id,
            'title' => 'At-Risk Student Alert',
            'message' => "Student {$student->name} in {$course->title} has a risk score of {$riskScore}%.",
            'link' => $link,
            'metadata' => [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'risk_score' => $riskScore,
            ],
        ]);
    }

    /**
     * Create an intervention recommendation notification (for instructors).
     */
    public function intervention(User $instructor, User $student, Course $course, string $recommendation, string $link): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_INTERVENTION,
            'user_id' => $instructor->id,
            'title' => 'Intervention Recommended',
            'message' => "Consider reaching out to {$student->name} in {$course->title}.",
            'link' => $link,
            'metadata' => [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'recommendation' => $recommendation,
            ],
        ]);
    }

    /**
     * Create a system notification.
     */
    public function systemNotification(User $user, string $title, string $message, ?string $link = null): Notification
    {
        return $this->create([
            'type' => Notification::TYPE_SYSTEM,
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'link' => $link,
        ]);
    }

    /**
     * Notify multiple users at once.
     */
    public function notifyMultiple(array $userIds, array $data): int
    {
        $notifications = [];

        foreach ($userIds as $userId) {
            $notifications[] = [
                'type' => $data['type'],
                'user_id' => $userId,
                'title' => $data['title'],
                'message' => $data['message'],
                'link' => $data['link'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'is_read' => false,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $created = Notification::insert($notifications);

        Log::info("Bulk notification created: {$created} notifications for type {$data['type']}");

        return $created;
    }

    /**
     * Get unread count for a user.
     */
    public function getUnreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)->unread()->count();
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Queue email notification (if user should receive it).
     */
    protected function queueEmail(Notification $notification): void
    {
        try {
            $user = $notification->user;

            if (!$user || !$user->email) {
                Log::warning("Cannot send email notification: no email for user {$notification->user_id}");
                return;
            }

            // Queue the email job
            EmailNotification::dispatch($notification, $user->email);

            Log::info("Email notification queued for user {$user->id}");
        } catch (\Exception $e) {
            Log::error("Failed to queue email notification: " . $e->getMessage());
        }
    }
}
