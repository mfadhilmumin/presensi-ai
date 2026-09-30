<?php

namespace App\Policies;

use App\Models\SchoolLocation;
use App\Models\User;

class SchoolLocationPolicy
{
    /**
     * Determine whether the user can view any school locations.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStudent();
    }

    /**
     * Determine whether the user can view the school location.
     */
    public function view(User $user, SchoolLocation $location): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student can view active locations
        return $location->is_active;
    }

    /**
     * Determine whether the user can create school locations.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the school location.
     */
    public function update(User $user, SchoolLocation $location): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the school location.
     */
    public function delete(User $user, SchoolLocation $location): bool
    {
        // Prevent deletion of default location
        if ($location->is_default) {
            return false;
        }

        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the school location.
     */
    public function restore(User $user, SchoolLocation $location): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the school location.
     */
    public function forceDelete(User $user, SchoolLocation $location): bool
    {
        // Prevent permanent deletion of default location
        if ($location->is_default) {
            return false;
        }

        return $user->isAdmin();
    }
}