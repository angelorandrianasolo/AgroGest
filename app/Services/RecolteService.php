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

class RecolteService
{
    public function declarer(array $data, User $user): Recolte
    {
        return DB::transaction(function () use ($data, $user) {
            $this->verifierDar($data['campagne_id'], $data['date_recolte']);

            $recolte = Recolte::create([
                'exploitation_id' => $data['exploitation_id'],
                'campagne_id' => $data['campagne_id'],
                'user_id' => $user->id,
                'unite_id' => $data['unite_id'],
                'quantite' => $data['quantite'],
                'date_recolte' => $data['date_recolte'],
                'statut' => StatutRecolte::EnAttente->value,
            ]);

            $this->historiser($recolte, $user, 'declaration', null, $recolte->toArray(), null);

            return $recolte;
        });
    }

    public function valider(Recolte $recolte, User $validateur): Recolte
    {
        return DB::transaction(function () use ($recolte, $validateur) {
            $this->verifierDar($recolte->campagne_id, $recolte->date_recolte->format('Y-m-d'));
            $avant = $recolte->toArray();

            $recolte->update([
                'statut' => StatutRecolte::Validee->value,
                'validee_par' => $validateur->id,
                'validee_le' => now(),
                'motif_rejet' => null,
            ]);

            $this->historiser($recolte, $validateur, 'validation', $avant, $recolte->fresh()->toArray(), null);
            return $recolte->fresh();
        });
    }

    public function rejeter(Recolte $recolte, User $validateur, string $motif): Recolte
    {
        return DB::transaction(function () use ($recolte, $validateur, $motif) {
            $avant = $recolte->toArray();
            $recolte->update([
                'statut' => StatutRecolte::Rejetee->value,
                'validee_par' => $validateur->id,
                'validee_le' => now(),
                'motif_rejet' => $motif,
            ]);
            $this->historiser($recolte, $validateur, 'rejet', $avant, $recolte->fresh()->toArray(), $motif);
            return $recolte->fresh();
        });
    }

    public function corrigerValidee(Recolte $recolte, User $gestionnaire, array $data, string $motif): Recolte
    {
        return DB::transaction(function () use ($recolte, $gestionnaire, $data, $motif) {
            $this->verifierDar($recolte->campagne_id, $data['date_recolte'] ?? $recolte->date_recolte->format('Y-m-d'));
            $avant = $recolte->toArray();

            $recolte->update([
                'quantite' => $data['quantite'] ?? $recolte->quantite,
                'date_recolte' => $data['date_recolte'] ?? $recolte->date_recolte,
                'unite_id' => $data['unite_id'] ?? $recolte->unite_id,
                'statut' => StatutRecolte::Validee->value, // reste validée
            ]);

            $this->historiser($recolte, $gestionnaire, 'correction', $avant, $recolte->fresh()->toArray(), $motif);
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
