<?php

namespace App\Policies;

use App\Models\User;

class EmailLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function retry(User $user): bool
    {
        return $user->role === 'admin';
    }
}
