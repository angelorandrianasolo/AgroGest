<?php

namespace App\Policies;

use App\Models\Stock;
use App\Models\User;

class StockPolicy
{
    public function view(User $user, Stock $stock): bool
    {
        return $user->estMembreActif($stock->exploitation_id);
    }

    public function createMovement(User $user, int $exploitationId): bool
    {
        return $user->estMembreActif($exploitationId);
    }
}
