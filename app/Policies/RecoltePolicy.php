<?php

namespace App\Policies;

use App\Enums\StatutRecolte;
use App\Models\Recolte;
use App\Models\User;

class RecoltePolicy
{
    public function view(User $user, Recolte $recolte): bool
    {
        return $user->estMembreActif($recolte->exploitation_id);
    }

    public function create(User $user, int $exploitationId): bool
    {
        return $user->estMembreActif($exploitationId);
    }

    public function validate(User $user, Recolte $recolte): bool
    {
        return $user->estGestionnaire($recolte->exploitation_id);
    }

    public function update(User $user, Recolte $recolte): bool
    {
        if ($user->estGestionnaire($recolte->exploitation_id)) {
            return true;
        }

        return $recolte->user_id === $user->id
            && in_array($recolte->statut?->value ?? $recolte->statut, [StatutRecolte::EnAttente->value, StatutRecolte::Rejetee->value], true);
    }
}
