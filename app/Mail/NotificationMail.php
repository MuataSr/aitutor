<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Mail\Mailable;

class NotificationMail extends Mailable
{
    public function __construct(protected Notification $notification)
    {
    }

    public function build(): self
    {
        $priorityLabel = match ($this->notification->priority) {
            'high' => 'Important',
            'medium' => 'Update',
            'low' => 'Notification',
            default => 'Notification',
        };

        return $this->subject("[AITutor] {$priorityLabel}: {$this->notification->title}")
            ->markdown('emails.notification', [
                'title' => $this->notification->title,
                'message' => $this->notification->message,
                'link' => $this->notification->link,
                'priority' => $this->notification->priority,
            ]);
    }
}
