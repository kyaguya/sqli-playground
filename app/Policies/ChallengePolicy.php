<?php

namespace App\Policies;

use App\Models\Challenge;
use App\Models\User;

class ChallengePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Challenge $challenge): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Challenge $challenge): bool
    {
        return $user->isAdmin();
    }

    public function previewInactive(User $user, Challenge $challenge): bool
    {
        return $user->isAdmin() || $user->isMentor();
    }

    public function manageHints(User $user, Challenge $challenge): bool
    {
        return $user->isAdmin();
    }
}
