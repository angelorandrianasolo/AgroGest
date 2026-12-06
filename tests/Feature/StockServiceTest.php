<?php

namespace Tests\Feature;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Enums\TypeMouvementStock;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_consommation_de_stock_decremente_et_bloque_si_insuffisant(): void
    {
        $user = User::factory()->create();
        $exploitation = Exploitation::create([
            'nom' => 'Ferme Test', 'localisation' => 'Tana', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $user->id,
        ]);
        ExploitationUser::create([
            'user_id' => $user->id, 'exploitation_id' => $exploitation->id, 'role' => RoleExploitation::Gestionnaire->value,
            'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString(),
        ]);
        $unite = UniteMesure::create(['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1]);
        $intrant = Intrant::create([
            'exploitation_id' => $exploitation->id, 'unite_id' => $unite->id, 'nom' => 'Engrais', 'categorie' => 'engrais', 'actif' => true, 'is_phytosanitaire' => false,
        ]);
        $stock = Stock::create(['exploitation_id' => $exploitation->id, 'intrant_id' => $intrant->id, 'quantite_disponible' => 10, 'seuil_alerte' => 2]);

        $service = app(StockService::class);
        $service->enregistrerMouvement([
            'stock_id' => $stock->id,
            'unite_id' => $unite->id,
            'type_mouvement' => TypeMouvementStock::Entree->value,
            'quantite' => 5,
            'date_mouvement' => now(),
            'motif' => 'Réappro',
        ], $user, $exploitation);

        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'quantite_disponible' => 15.000]);
        $this->assertDatabaseCount('mouvements_stock', 1);

        $this->expectException(ValidationException::class);
        $service->enregistrerMouvement([
            'stock_id' => $stock->id,
            'unite_id' => $unite->id,
            'type_mouvement' => TypeMouvementStock::Sortie->value,
            'quantite' => 999,
            'date_mouvement' => now(),
            'motif' => 'Trop',
        ], $user, $exploitation);
    }
}
