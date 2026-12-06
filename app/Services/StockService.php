<?php

namespace App\Services;

use App\Enums\TypeMouvementStock;
use App\Events\StockCritical;
use App\Models\Exploitation;
use App\Models\MouvementStock;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function enregistrerMouvement(array $data, User $user, Exploitation $exploitation): MouvementStock
    {
        return DB::transaction(function () use ($data, $user, $exploitation) {
            $stock = Stock::query()
                ->where('id', $data['stock_id'])
                ->where('exploitation_id', $exploitation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $type = $data['type_mouvement'];
            $quantite = (float) $data['quantite'];

            if ($quantite <= 0) {
                throw ValidationException::withMessages(['quantite' => 'La quantité doit être positive.']);
            }

            // Règles simples de permissions métier (complétées par Policy côté contrôleur)
            if (in_array($type, [TypeMouvementStock::Entree->value, TypeMouvementStock::AjustementPositif->value], true)) {
                // réservé gestionnaire (contrôlé aussi par Policy)
            }

            if ($type === TypeMouvementStock::Consommation->value) {
                if (empty($data['campagne_id'])) {
                    throw ValidationException::withMessages(['campagne_id' => 'La campagne est obligatoire pour une consommation.']);
                }
            }

            $delta = $this->delta($type, $quantite);
            $nouveauSolde = (float) $stock->quantite_disponible + $delta;

            if ($nouveauSolde < 0) {
                throw ValidationException::withMessages([
                    'quantite' => 'Stock insuffisant. Quantité disponible: ' . $stock->quantite_disponible,
                ]);
            }

            $mouvement = MouvementStock::create([
                'exploitation_id' => $exploitation->id,
                'stock_id' => $stock->id,
                'campagne_id' => $data['campagne_id'] ?? null,
                'unite_id' => $data['unite_id'],
                'user_id' => $user->id,
                'type_mouvement' => $type,
                'quantite' => $quantite,
                'date_mouvement' => $data['date_mouvement'] ?? now(),
                'motif' => $data['motif'] ?? null,
                'mouvement_origine_id' => $data['mouvement_origine_id'] ?? null,
            ]);

            $stock->quantite_disponible = $nouveauSolde;
            $stock->save();

            if ($stock->seuil_alerte !== null && (float) $stock->quantite_disponible <= (float) $stock->seuil_alerte) {
                DB::afterCommit(function () use ($stock) {
                    event(new StockCritical($stock->fresh('intrant')));
                });
            }

            return $mouvement;
        });
    }

    private function delta(string $type, float $quantite): float
    {
        return match ($type) {
            TypeMouvementStock::Entree->value, TypeMouvementStock::AjustementPositif->value => $quantite,
            TypeMouvementStock::Sortie->value, TypeMouvementStock::Consommation->value, TypeMouvementStock::AjustementNegatif->value => -$quantite,
            default => throw ValidationException::withMessages(['type_mouvement' => 'Type de mouvement invalide.']),
        };
    }
}
