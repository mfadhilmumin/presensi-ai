<?php

namespace App\Policies;

use App\Models\ClassModel;
use App\Models\User;

class ClassPolicy
{
    /**
     * Determine whether the user can view any classes.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStudent();
    }

    /**
     * Determine whether the user can view the class.
     */
    public function view(User $user, ClassModel $class): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student can view active classes
        return $class->is_active;
    }

    /**
     * Determine whether the user can create classes.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the class.
     */
    public function update(User $user, ClassModel $class): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the class.
     */
    public function delete(User $user, ClassModel $class): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the class.
     */
    public function restore(User $user, ClassModel $class): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the class.
     */
    public function forceDelete(User $user, ClassModel $class): bool
    {
        return $user->isAdmin();
    }
}