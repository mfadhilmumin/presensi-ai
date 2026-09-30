<?php

namespace App\Mail;

use App\Models\EmailLog;
use App\Models\Student;
use Illuminate\Mail\Mailable;

class AttendanceNotificationMailable extends Mailable
{
    public Student $student;
    public EmailLog $emailLog;
    public string $notificationType;
    public string $parentName;

    /**
     * Create a new message instance.
     */
    public function __construct(
        Student $student,
        EmailLog $emailLog
    ) {
        $this->student = $student;
        $this->emailLog = $emailLog;
        $this->notificationType = $emailLog->type;
        $this->parentName = $student->parent?->name ?? 'Orang Tua';
    }

    /**
     * Build the message.
     */
    public function build(): static
    {
        $viewName = match ($this->notificationType) {
            'failed' => 'emails.attendance.failed',
            'late' => 'emails.attendance.late',
            default => 'emails.attendance.recorded',
        };

        return $this->subject($this->emailLog->subject)
            ->view($viewName)
            ->with([
                'student' => $this->student,
                'emailLog' => $this->emailLog,
                'parentName' => $this->parentName,
                'notificationType' => $this->notificationType,
            ]);
    }
}