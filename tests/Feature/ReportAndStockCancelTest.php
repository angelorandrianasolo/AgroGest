<?php

namespace Tests\Feature;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Parcelle;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportAndStockCancelTest extends TestCase
{
    use RefreshDatabase;

    public function test_gestionnaire_peut_exporter_rapport_campagne_csv(): void
    {
        $gestionnaire = User::create(['nom' => 'Gest', 'email' => 'g@example.com', 'password' => Hash::make('password'), 'statut' => 'actif']);
        $exploitation = Exploitation::create(['nom' => 'Ferme', 'type' => 'maraichage', 'localisation' => 'Antananarivo', 'statut' => 'actif', 'created_by' => $gestionnaire->id]);
        ExploitationUser::create(['user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id, 'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString()]);
        $kg = UniteMesure::create(['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1]);
        $culture = Culture::create(['nom' => 'Tomate', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'code' => 'P1', 'nom' => 'Nord', 'superficie' => 1, 'statut' => 'active']);
        $campagne = Campagne::create(['exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id, 'nom' => 'Campagne test', 'date_debut_prevue' => now()->toDateString(), 'statut' => 'en_cours']);

        $response = $this->actingAs($gestionnaire)->get(route('rapports.export', [$exploitation, 'campagne_id' => $campagne->id]));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }

    public function test_contre_mouvement_annule_une_entree_et_reste_trace(): void
    {
        $gestionnaire = User::create(['nom' => 'Gest', 'email' => 'g2@example.com', 'password' => Hash::make('password'), 'statut' => 'actif']);
        $exploitation = Exploitation::create(['nom' => 'Ferme 2', 'type' => 'maraichage', 'localisation' => 'Antananarivo', 'statut' => 'actif', 'created_by' => $gestionnaire->id]);
        ExploitationUser::create(['user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id, 'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString()]);
        $kg = UniteMesure::create(['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1]);
        $intrant = Intrant::create(['exploitation_id' => $exploitation->id, 'nom' => 'Engrais', 'unite_id' => $kg->id, 'actif' => true]);
        $stock = Stock::create(['exploitation_id' => $exploitation->id, 'intrant_id' => $intrant->id, 'quantite_disponible' => 0, 'seuil_alerte' => 1]);

        $service = app(StockService::class);
        $entree = $service->enregistrerMouvement([
            'stock_id' => $stock->id,
            'type_mouvement' => 'entree',
            'quantite' => 10,
            'unite_id' => $kg->id,
            'motif' => 'Achat',
        ], $gestionnaire, $exploitation);

        $this->assertEquals(10.0, (float) $stock->fresh()->quantite_disponible);

        $contre = $service->annulerMouvement($entree, $gestionnaire, $exploitation, 'Erreur de saisie');
        $this->assertEquals(0.0, (float) $stock->fresh()->quantite_disponible);
        $this->assertEquals($entree->id, $contre->mouvement_origine_id);
        $this->assertDatabaseCount('mouvements_stock', 2);
    }
}
