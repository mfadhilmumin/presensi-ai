<?php

namespace App\Listeners;

use App\Events\AttendanceFailed;
use App\Events\AttendanceRecorded;
use App\Services\EmailNotificationService;

class NotifyParentOnAttendance
{
    public function __construct(
        protected EmailNotificationService $emailService
    ) {
    }

    /**
     * Handle attendance recorded events.
     */
    public function onAttendanceRecorded(AttendanceRecorded $event): void
    {
        $record = $event->record;

        $type = $record->status === 'late' ? 'late' : 'recorded';

        $this->emailService->queueAttendanceNotification($record, $type);
    }

    /**
     * Handle attendance failed events.
     */
    public function onAttendanceFailed(AttendanceFailed $event): void
    {
        $queue = $event->queue;
        $studentId = $queue->student_id;

        $this->emailService->queueFailureNotification(
            $studentId,
            $queue->id,
            $queue->error_message
        );
    }
}