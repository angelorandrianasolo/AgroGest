<?php

namespace App\Services;

use App\Models\Traitement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\CacheService;
use Illuminate\Validation\ValidationException;

class TraitementService
{
    public function enregistrer(array $data, User $user): Traitement
    {
        return DB::transaction(function () use ($data, $user) {
            $intrant = \App\Models\Intrant::where('id', $data['intrant_id'])
                ->where('exploitation_id', $data['exploitation_id'])
                ->firstOrFail();

            if (! $intrant->is_phytosanitaire) {
                throw ValidationException::withMessages(['intrant_id' => 'L\'intrant sélectionné n\'est pas phytosanitaire.']);
            }

            if ($intrant->delai_avant_recolte_jours === null) {
                throw ValidationException::withMessages(['intrant_id' => 'DAR manquant pour cet intrant phytosanitaire. Traitement refusé (aucune valeur réglementaire inventée).']);
            }
            $dar = (int) $intrant->delai_avant_recolte_jours;
            if ($dar < 0) {
                throw ValidationException::withMessages(['intrant_id' => 'DAR invalide.']);
            }
            $dateTraitement = Carbon::parse($data['date_traitement'])->startOfDay();
            $dateAutorisee = $dateTraitement->copy()->addDays($dar);

            $traitement = Traitement::create([
                'exploitation_id' => $data['exploitation_id'],
                'campagne_id' => $data['campagne_id'],
                'activite_id' => $data['activite_id'] ?? null,
                'intrant_id' => $intrant->id,
                'user_id' => $user->id,
                'produit_snapshot' => $intrant->nom,
                'substance_active_snapshot' => $intrant->substance_active,
                'quantite_appliquee' => $data['quantite_appliquee'],
                'unite_id' => $data['unite_id'],
                'date_traitement' => $dateTraitement->toDateString(),
                'dar_jours_snapshot' => $dar,
                'date_recolte_autorisee' => $dateAutorisee->toDateString(),
                'mouvement_stock_id' => $data['mouvement_stock_id'] ?? null,
                'photo_preuve_path' => $data['photo_preuve_path'] ?? null,
            ]);

            CacheService::forgetDashboard();
            return $traitement;
        });
    }
}
