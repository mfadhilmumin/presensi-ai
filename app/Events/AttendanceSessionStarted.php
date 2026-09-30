<?php

namespace App\Events;

use App\Models\AttendanceSession;

class AttendanceSessionStarted
{
    public AttendanceSession $session;

    /**
     * Create a new event instance.
     */
    public function __construct(AttendanceSession $session)
    {
        $this->session = $session->load('class');
    }
}