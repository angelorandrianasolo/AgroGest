<?php

namespace App\Services;

use App\Enums\StatutRecolte;
use App\Models\HistoriqueRecolte;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AuditService;
use App\Services\CacheService;

class RecolteService
{
    public function declarer(array $data, User $user): Recolte
    {
        return DB::transaction(function () use ($data, $user) {
            $campagne = \App\Models\Campagne::where('id', $data['campagne_id'])
                ->where('exploitation_id', $data['exploitation_id'])->firstOrFail();
            $this->verifierDar($campagne->id, $data['date_recolte']);

            $recolte = Recolte::create([
                'exploitation_id' => $data['exploitation_id'],
                'campagne_id' => $campagne->id,
                'user_id' => $user->id,
                'unite_id' => $data['unite_id'],
                'quantite' => $data['quantite'],
                'date_recolte' => $data['date_recolte'],
                'statut' => StatutRecolte::EnAttente->value,
                'photo' => $data['photo'] ?? null,
            ]);

            $this->historiser($recolte, $user, 'declaration', null, $recolte->toArray(), null);
            AuditService::log('recolte.declaration', $recolte, null, $recolte->toArray(), $recolte->exploitation_id);

            CacheService::forgetDashboard();
            return $recolte;

        });
    }

    public function modifierEnAttente(Recolte $recolte, User $user, array $data): Recolte
    {
        return DB::transaction(function () use ($recolte, $user, $data) {
            if ($recolte->statut !== StatutRecolte::EnAttente) {
                throw ValidationException::withMessages(['statut' => 'Seule une récolte en attente peut être modifiée par son auteur.']);
            }
            if ($recolte->user_id !== $user->id && ! $user->estGestionnaire($recolte->exploitation_id) && ! $user->is_platform_admin) {
                throw ValidationException::withMessages(['autorisation' => 'Seul l\'auteur ou un gestionnaire peut modifier cette récolte.']);
            }
            $date = $data['date_recolte'] ?? $recolte->date_recolte->format('Y-m-d');
            $this->verifierDar($recolte->campagne_id, $date);
            $avant = $recolte->toArray();
            $recolte->update([
                'quantite' => $data['quantite'] ?? $recolte->quantite,
                'date_recolte' => $date,
                'unite_id' => $data['unite_id'] ?? $recolte->unite_id,
            ]);
            $this->historiser($recolte, $user, 'modification', $avant, $recolte->fresh()->toArray(), $data['motif'] ?? null);
            AuditService::log('recolte.modification', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function resoumettre(Recolte $recolte, User $user, array $data = []): Recolte
    {
        return DB::transaction(function () use ($recolte, $user, $data) {
            if ($recolte->statut !== StatutRecolte::Rejetee) {
                throw ValidationException::withMessages(['statut' => 'Seule une récolte rejetée peut être resoumise.']);
            }
            if ($recolte->user_id !== $user->id && ! $user->estGestionnaire($recolte->exploitation_id) && ! $user->is_platform_admin) {
                throw ValidationException::withMessages(['autorisation' => 'Non autorisé.']);
            }
            $date = $data['date_recolte'] ?? $recolte->date_recolte->format('Y-m-d');
            $this->verifierDar($recolte->campagne_id, $date);
            $avant = $recolte->toArray();
            $recolte->update([
                'quantite' => $data['quantite'] ?? $recolte->quantite,
                'date_recolte' => $date,
                'unite_id' => $data['unite_id'] ?? $recolte->unite_id,
                'statut' => StatutRecolte::EnAttente->value,
                'motif_rejet' => null,
                'validee_par' => null,
                'validee_le' => null,
            ]);
            $this->historiser($recolte, $user, 'resoumission', $avant, $recolte->fresh()->toArray(), $data['motif'] ?? null);
            AuditService::log('recolte.resoumission', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function annuler(Recolte $recolte, User $user, ?string $motif = null): Recolte
    {
        return DB::transaction(function () use ($recolte, $user, $motif) {
            if (in_array($recolte->statut, [StatutRecolte::Annulee], true)) {
                throw ValidationException::withMessages(['statut' => 'Récolte déjà annulée.']);
            }
            $autorise = $recolte->user_id === $user->id || $user->estGestionnaire($recolte->exploitation_id) || $user->is_platform_admin;
            if (! $autorise) throw ValidationException::withMessages(['autorisation' => 'Non autorisé.']);
            $avant = $recolte->toArray();
            $recolte->update(['statut' => StatutRecolte::Annulee->value]);
            $this->historiser($recolte, $user, 'annulation', $avant, $recolte->fresh()->toArray(), $motif);
            AuditService::log('recolte.annulation', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function valider(Recolte $recolte, User $validateur): Recolte
    {
        return DB::transaction(function () use ($recolte, $validateur) {
            if ($recolte->statut !== StatutRecolte::EnAttente) {
                throw ValidationException::withMessages(['statut' => 'Seule une récolte en attente peut être validée.']);
            }
            $this->verifierDar($recolte->campagne_id, $recolte->date_recolte->format('Y-m-d'));
            $avant = $recolte->toArray();

            $recolte->update([
                'statut' => StatutRecolte::Validee->value,
                'validee_par' => $validateur->id,
                'validee_le' => now(),
                'motif_rejet' => null,
            ]);

            $this->historiser($recolte, $validateur, 'validation', $avant, $recolte->fresh()->toArray(), null);
            AuditService::log('recolte.validation', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function rejeter(Recolte $recolte, User $validateur, string $motif): Recolte
    {
        return DB::transaction(function () use ($recolte, $validateur, $motif) {
            if ($recolte->statut !== StatutRecolte::EnAttente) {
                throw ValidationException::withMessages(['statut' => 'Seule une récolte en attente peut être rejetée.']);
            }
            $avant = $recolte->toArray();
            $recolte->update([
                'statut' => StatutRecolte::Rejetee->value,
                'validee_par' => $validateur->id,
                'validee_le' => now(),
                'motif_rejet' => $motif,
            ]);
            $this->historiser($recolte, $validateur, 'rejet', $avant, $recolte->fresh()->toArray(), $motif);
            AuditService::log('recolte.rejet', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function corrigerValidee(Recolte $recolte, User $gestionnaire, array $data, string $motif): Recolte
    {
        return DB::transaction(function () use ($recolte, $gestionnaire, $data, $motif) {
            if ($recolte->statut !== StatutRecolte::Validee) {
                throw ValidationException::withMessages(['statut' => 'Seule une récolte validée peut être corrigée par ce flux.']);
            }
            $this->verifierDar($recolte->campagne_id, $data['date_recolte'] ?? $recolte->date_recolte->format('Y-m-d'));
            $avant = $recolte->toArray();

            $recolte->update([
                'quantite' => $data['quantite'] ?? $recolte->quantite,
                'date_recolte' => $data['date_recolte'] ?? $recolte->date_recolte,
                'unite_id' => $data['unite_id'] ?? $recolte->unite_id,
                'statut' => StatutRecolte::Validee->value, // reste validée
            ]);

            $this->historiser($recolte, $gestionnaire, 'correction', $avant, $recolte->fresh()->toArray(), $motif);
            AuditService::log('recolte.correction', $recolte, $avant, $recolte->fresh()->toArray(), $recolte->exploitation_id);
            CacheService::forgetDashboard();
            return $recolte->fresh();
        });
    }

    public function verifierDar(int $campagneId, string $dateRecolte): void
    {
        $date = Carbon::parse($dateRecolte)->startOfDay();
        $bloquant = Traitement::query()
            ->where('campagne_id', $campagneId)
            ->whereDate('date_recolte_autorisee', '>', $date->toDateString())
            ->orderByDesc('date_recolte_autorisee')
            ->first();

        if ($bloquant) {
            throw ValidationException::withMessages([
                'date_recolte' => 'Récolte bloquée par le DAR. Date autorisée: ' . $bloquant->date_recolte_autorisee->format('Y-m-d'),
            ]);
        }
    }

    private function historiser(Recolte $recolte, User $user, string $action, ?array $avant, ?array $apres, ?string $motif): void
    {
        HistoriqueRecolte::create([
            'exploitation_id' => $recolte->exploitation_id,
            'recolte_id' => $recolte->id,
            'user_id' => $user->id,
            'action' => $action,
            'anciennes_valeurs' => $avant,
            'nouvelles_valeurs' => $apres,
            'motif' => $motif,
            'date_action' => now(),
        ]);
    }
}
