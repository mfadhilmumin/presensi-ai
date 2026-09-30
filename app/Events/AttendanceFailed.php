<?php

namespace App\Events;

use App\Models\AttendanceQueue;

class AttendanceFailed
{
    public AttendanceQueue $queue;

    /**
     * Create a new event instance.
     */
    public function __construct(AttendanceQueue $queue)
    {
        $this->queue = $queue->load(['student.user', 'session']);
    }
}