<?php

namespace App\Services;

use App\Enums\StatutCampagne;
use App\Models\Campagne;
use App\Models\Parcelle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampagneService
{
    public function demarrer(Campagne $campagne): Campagne
    {
        return DB::transaction(function () use ($campagne) {
            // verrouiller la parcelle pour éviter 2 campagnes en cours en concurrence
            Parcelle::query()->where('id', $campagne->parcelle_id)->lockForUpdate()->firstOrFail();
            $campagne->refresh();

            $enCours = Campagne::query()
                ->where('parcelle_id', $campagne->parcelle_id)
                ->where('statut', StatutCampagne::EnCours->value)
                ->where('id', '!=', $campagne->id)
                ->exists();

            if ($enCours) {
                throw ValidationException::withMessages([
                    'statut' => 'Une campagne est déjà en cours sur cette parcelle.',
                ]);
            }

            $campagne->update([
                'statut' => StatutCampagne::EnCours->value,
                'date_debut_reelle' => $campagne->date_debut_reelle ?? now()->toDateString(),
            ]);

            return $campagne->refresh();
        });
    }

    public function terminer(Campagne $campagne): Campagne
    {
        $campagne->update([
            'statut' => StatutCampagne::Terminee->value,
            'date_fin_reelle' => $campagne->date_fin_reelle ?? now()->toDateString(),
        ]);

        return $campagne->refresh();
    }
}
