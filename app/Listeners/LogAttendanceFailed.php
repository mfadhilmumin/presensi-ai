<?php

namespace App\Listeners;

use App\Events\AttendanceFailed;
use Illuminate\Support\Facades\Log;

class LogAttendanceFailed
{
    /**
     * Handle the event.
     */
    public function handle(AttendanceFailed $event): void
    {
        $queue = $event->queue;

        Log::warning('Attendance processing failed', [
            'queue_id' => $queue->id,
            'student_id' => $queue->student_id,
            'session_id' => $queue->session_id,
            'attempts' => $queue->attempts,
            'max_attempts' => $queue->max_attempts,
            'error' => $queue->error_message,
        ]);
    }
}