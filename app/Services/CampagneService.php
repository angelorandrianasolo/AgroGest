<?php

namespace App\Services;

use App\Enums\StatutCampagne;
use App\Models\Campagne;
use App\Models\Parcelle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AuditService;
use App\Services\CacheService;

class CampagneService
{
    public function demarrer(Campagne $campagne): Campagne
    {
        return DB::transaction(function () use ($campagne) {
            Parcelle::query()->where('id', $campagne->parcelle_id)->lockForUpdate()->firstOrFail();
            $campagne->refresh();

            if ($campagne->statut !== StatutCampagne::Planifiee) {
                throw ValidationException::withMessages(['statut' => 'Seule une campagne planifiée peut être démarrée.']);
            }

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

            $avant = $campagne->toArray();
            $campagne->update([
                'statut' => StatutCampagne::EnCours->value,
                'date_debut_reelle' => $campagne->date_debut_reelle ?? now()->toDateString(),
            ]);
            $campagne = $campagne->refresh();
            AuditService::log('campagne.demarrage', $campagne, $avant, $campagne->toArray(), $campagne->exploitation_id);

            CacheService::forgetDashboard();
            return $campagne;
        });
    }

    public function terminer(Campagne $campagne): Campagne
    {
        return DB::transaction(function () use ($campagne) {
            $campagne->refresh();
            if ($campagne->statut !== StatutCampagne::EnCours) {
                throw ValidationException::withMessages(['statut' => 'Seule une campagne en cours peut être terminée.']);
            }
            $fin = $campagne->date_fin_reelle ?? now()->toDateString();
            if ($campagne->date_debut_reelle && Carbon::parse($fin)->lt(Carbon::parse($campagne->date_debut_reelle))) {
                throw ValidationException::withMessages(['date_fin_reelle' => 'La date de fin ne peut pas précéder la date de début.']);
            }
            $avant = $campagne->toArray();
            $campagne->update([
                'statut' => StatutCampagne::Terminee->value,
                'date_fin_reelle' => $fin,
            ]);
            $campagne = $campagne->refresh();
            AuditService::log('campagne.fin', $campagne, $avant, $campagne->toArray(), $campagne->exploitation_id);
            CacheService::forgetDashboard();
            return $campagne;
        });
    }
}
