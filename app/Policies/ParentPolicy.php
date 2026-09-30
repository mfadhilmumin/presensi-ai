<?php

namespace App\Policies;

use App\Models\StudentParent;
use App\Models\User;

class ParentPolicy
{
    /**
     * Determine whether the user can view any parents.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the parent.
     */
    public function view(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create parents.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the parent.
     */
    public function update(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the parent.
     */
    public function delete(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the parent.
     */
    public function restore(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the parent.
     */
    public function forceDelete(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can link a student to the parent.
     */
    public function linkStudent(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can unlink a student from the parent.
     */
    public function unlinkStudent(User $user, StudentParent $parent): bool
    {
        return $user->isAdmin();
    }
}