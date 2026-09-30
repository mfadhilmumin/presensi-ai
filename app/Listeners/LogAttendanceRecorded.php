<?php

namespace App\Listeners;

use App\Events\AttendanceFailed;
use App\Events\AttendanceRecorded;
use App\Models\AttendanceQueue;
use Illuminate\Support\Facades\Log;

class LogAttendanceRecorded
{
    /**
     * Handle the event.
     */
    public function handle(AttendanceRecorded $event): void
    {
        $record = $event->record;

        Log::info('Attendance recorded', [
            'record_id' => $record->id,
            'student_id' => $record->student_id,
            'session_id' => $record->session_id,
            'status' => $record->status,
            'attendance_date' => $record->attendance_date?->toDateString(),
        ]);
    }
}