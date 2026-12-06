<?php

namespace App\Policies;

use App\Models\Campagne;
use App\Models\User;

class CampagnePolicy
{
    public function view(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id) || $this->estAffecte($user, $campagne->id);
    }

    public function manage(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id);
    }

    private function estAffecte(User $user, int $campagneId): bool
    {
        return $user->campagnesAffectees()->where('campagnes.id', $campagneId)->wherePivot('actif', true)->exists();
    }
}
