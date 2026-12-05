<?php

namespace App\Policies;

use App\Models\Match1;
use App\Models\User;

class Match1Policy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Match1 $match): bool
    {
        return true;
    }

    public function create(User $user, int|string $teamId): bool
    {
        return $user->role === User::ROLE_MANAGER
            && $user->equipes()->whereKey((int) $teamId)->exists();
    }

    public function update(User $user, Match1 $match): bool
    {
        return $user->role === User::ROLE_MANAGER
            && (int) $match->equipe?->user_id === $user->id;
    }

    public function delete(User $user, Match1 $match): bool
    {
        return $this->update($user, $match);
    }
}
