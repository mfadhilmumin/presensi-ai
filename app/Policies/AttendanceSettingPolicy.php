<?php

namespace App\Policies;

use App\Models\AttendanceSetting;
use App\Models\User;

class AttendanceSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, AttendanceSetting $setting): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AttendanceSetting $setting): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, AttendanceSetting $setting): bool
    {
        return $user->isAdmin();
    }
}