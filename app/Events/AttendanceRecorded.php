<?php

namespace App\Events;

use App\Models\AttendanceRecord;

class AttendanceRecorded
{
    public AttendanceRecord $record;

    /**
     * Create a new event instance.
     */
    public function __construct(AttendanceRecord $record)
    {
        $this->record = $record->load(['student.user', 'session']);
    }
}