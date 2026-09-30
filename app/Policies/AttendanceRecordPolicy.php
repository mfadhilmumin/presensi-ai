<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * Determine whether the user can view any attendance records.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the attendance record.
     */
    public function view(User $user, AttendanceRecord $record): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view reports based on attendance records.
     */
    public function viewReport(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can preview export data.
     */
    public function exportPreview(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the attendance record.
     */
    public function update(User $user, AttendanceRecord $record): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the attendance record.
     */
    public function delete(User $user, AttendanceRecord $record): bool
    {
        return $user->isAdmin();
    }
}
