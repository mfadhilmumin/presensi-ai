<?php

namespace App\Policies;

use App\Models\FaceEmbedding;
use App\Models\User;

class FaceEmbeddingPolicy
{
    /**
     * Determine whether the user can view any face embeddings.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the face embedding.
     */
    public function view(User $user, FaceEmbedding $embedding): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create / enroll face embeddings.
     * Admin-only: used for admin face enrollment endpoint.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update (toggle active) face embeddings.
     */
    public function update(User $user, FaceEmbedding $embedding): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete / reset face embeddings.
     */
    public function delete(User $user, FaceEmbedding $embedding): bool
    {
        return $user->isAdmin();
    }
}
