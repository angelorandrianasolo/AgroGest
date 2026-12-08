<?php

namespace App\Services;

use App\Enums\TypeMouvementStock;
use App\Events\StockCritical;
use App\Models\Exploitation;
use App\Models\MouvementStock;
use App\Models\Stock;
use App\Models\User;
use App\Models\Campagne;
use App\Models\UniteMesure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AuditService;
use App\Services\CacheService;

class StockService
{
    public function enregistrerMouvement(array $data, User $user, Exploitation $exploitation): MouvementStock
    {
        return DB::transaction(function () use ($data, $user, $exploitation) {
            $stock = Stock::query()
                ->where('id', $data['stock_id'])
                ->where('exploitation_id', $exploitation->id)
                ->lockForUpdate()
                ->with('intrant.unite')
                ->firstOrFail();

            $type = $data['type_mouvement'];
            $quantite = (float) $data['quantite'];
            if ($quantite <= 0) {
                throw ValidationException::withMessages(['quantite' => 'La quantité doit être positive.']);
            }

            if ($type === TypeMouvementStock::Consommation->value) {
                if (empty($data['campagne_id'])) {
                    throw ValidationException::withMessages(['campagne_id' => 'La campagne est obligatoire pour une consommation.']);
                }
                Campagne::where('id', $data['campagne_id'])
                    ->where('exploitation_id', $exploitation->id)
                    ->firstOrFail();
            } elseif (!empty($data['campagne_id'])) {
                Campagne::where('id', $data['campagne_id'])
                    ->where('exploitation_id', $exploitation->id)
                    ->firstOrFail();
            }

            $unite = UniteMesure::findOrFail($data['unite_id']);
            $uniteStock = $stock->intrant?->unite;
            $quantiteStock = $this->convertirVersUniteStock($quantite, $unite, $uniteStock);

            $delta = $this->delta($type, $quantiteStock);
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

            AuditService::log('stock.mouvement', $mouvement, null, [
                'stock_id' => $stock->id,
                'type_mouvement' => $type,
                'quantite' => $quantite,
                'quantite_stock_apres' => $nouveauSolde,
                'campagne_id' => $mouvement->campagne_id,
            ], $exploitation->id);

            if ($stock->seuil_alerte !== null && (float) $stock->quantite_disponible <= (float) $stock->seuil_alerte) {
                DB::afterCommit(function () use ($stock) {
                    event(new StockCritical($stock->fresh('intrant')));
                });
            }

            CacheService::forgetDashboard();
            return $mouvement;
        });
    }

    private function convertirVersUniteStock(float $quantite, UniteMesure $uniteMouvement, ?UniteMesure $uniteStock): float
    {
        if (! $uniteStock) {
            return $quantite;
        }
        if ($uniteMouvement->id === $uniteStock->id) {
            return $quantite;
        }
        if (($uniteMouvement->categorie ?? null) !== ($uniteStock->categorie ?? null)) {
            throw ValidationException::withMessages(['unite_id' => 'Unité incompatible avec l\'unité du stock.']);
        }
        // conversion via facteur vers unité de référence de la même catégorie
        $facteurMvt = (float) ($uniteMouvement->facteur_conversion ?? 1);
        $facteurStock = (float) ($uniteStock->facteur_conversion ?? 1);
        if ($facteurStock <= 0) {
            throw ValidationException::withMessages(['unite_id' => 'Facteur de conversion du stock invalide.']);
        }
        // quantité en unité de référence = quantite * facteurMvt ; puis en unité stock = / facteurStock
        return ($quantite * $facteurMvt) / $facteurStock;
    }

    public function annulerMouvement(MouvementStock $mouvement, User $user, Exploitation $exploitation, ?string $motif = null): MouvementStock
    {
        return DB::transaction(function () use ($mouvement, $user, $exploitation, $motif) {
            $mouvement = MouvementStock::where('id', $mouvement->id)->where('exploitation_id', $exploitation->id)->lockForUpdate()->firstOrFail();
            $existeDeja = MouvementStock::where('mouvement_origine_id', $mouvement->id)->exists();
            if ($existeDeja) {
                throw ValidationException::withMessages(['mouvement' => 'Ce mouvement a déjà été annulé par un contre-mouvement.']);
            }

            $inverse = match ($mouvement->type_mouvement->value ?? $mouvement->type_mouvement) {
                TypeMouvementStock::StockInitial->value => TypeMouvementStock::AjustementNegatif->value,
                TypeMouvementStock::Entree->value => TypeMouvementStock::AjustementNegatif->value,
                TypeMouvementStock::Sortie->value => TypeMouvementStock::AjustementPositif->value,
                TypeMouvementStock::Consommation->value => TypeMouvementStock::AjustementPositif->value,
                TypeMouvementStock::AjustementPositif->value => TypeMouvementStock::AjustementNegatif->value,
                TypeMouvementStock::AjustementNegatif->value => TypeMouvementStock::AjustementPositif->value,
                default => throw ValidationException::withMessages(['type_mouvement' => 'Type de mouvement invalide.']),
            };

            return $this->enregistrerMouvement([
                'stock_id' => $mouvement->stock_id,
                'campagne_id' => $mouvement->campagne_id,
                'unite_id' => $mouvement->unite_id,
                'type_mouvement' => $inverse,
                'quantite' => (float) $mouvement->quantite,
                'date_mouvement' => now(),
                'motif' => $motif ?: "Contre-mouvement annulation #{$mouvement->id}",
                'mouvement_origine_id' => $mouvement->id,
            ], $user, $exploitation);
        });
    }

    private function delta(string $type, float $quantite): float
    {
        return match ($type) {
            TypeMouvementStock::StockInitial->value, TypeMouvementStock::Entree->value, TypeMouvementStock::AjustementPositif->value => $quantite,
            TypeMouvementStock::Sortie->value, TypeMouvementStock::Consommation->value, TypeMouvementStock::AjustementNegatif->value => -$quantite,
            default => throw ValidationException::withMessages(['type_mouvement' => 'Type de mouvement invalide.']),
        };
    }
}
