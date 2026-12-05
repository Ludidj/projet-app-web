<?php

namespace App\Policies;

use App\Models\Joueur;
use App\Models\User;

class JoueurPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Joueur $joueur): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function update(User $user, Joueur $joueur): bool
    {
        return $user->role === User::ROLE_MANAGER
            && (int) $joueur->equipe?->user_id === $user->id;
    }

    public function delete(User $user, Joueur $joueur): bool
    {
        return $this->update($user, $joueur);
    }
}
