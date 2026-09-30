<?php

namespace App\Policies;

use App\Models\AttendanceSession;
use App\Models\User;

class AttendanceSessionPolicy
{
    /**
     * Determine whether the user can view any attendance sessions.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStudent();
    }

    /**
     * Determine whether the user can view the attendance session.
     */
    public function view(User $user, AttendanceSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student can view active sessions
        return $session->is_active;
    }

    /**
     * Determine whether the user can create attendance sessions.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the attendance session.
     */
    public function update(User $user, AttendanceSession $session): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the attendance session.
     */
    public function delete(User $user, AttendanceSession $session): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the attendance session.
     */
    public function restore(User $user, AttendanceSession $session): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the attendance session.
     */
    public function forceDelete(User $user, AttendanceSession $session): bool
    {
        return $user->isAdmin();
    }
}