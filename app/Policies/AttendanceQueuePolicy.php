<?php

namespace App\Policies;

use App\Models\AttendanceQueue;
use App\Models\User;

class AttendanceQueuePolicy
{
    /**
     * Determine whether the user can view any attendance queues.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the attendance queue.
     */
    public function view(User $user, AttendanceQueue $queue): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student can view their own attendance queue
        return $user->student?->id === $queue->student_id;
    }

    /**
     * Determine whether the user can retry the attendance queue.
     */
    public function retry(User $user, AttendanceQueue $queue): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the attendance queue.
     */
    public function update(User $user, AttendanceQueue $queue): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the attendance queue.
     */
    public function delete(User $user, AttendanceQueue $queue): bool
    {
        return $user->isAdmin();
    }
}
