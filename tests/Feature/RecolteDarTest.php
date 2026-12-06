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
use App\Models\Traitement;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\RecolteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecolteDarTest extends TestCase
{
    use RefreshDatabase;

    public function test_recolte_est_bloquee_si_dar_non_respecte(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = Exploitation::create([
            'nom' => 'Ferme DAR', 'localisation' => 'Tana', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $gestionnaire->id,
        ]);
        ExploitationUser::create([
            'user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id,
            'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString(),
        ]);

        $unite = UniteMesure::create(['nom' => 'Kilogramme', 'symbole' => 'kg2', 'categorie' => 'masse', 'facteur_conversion' => 1]);
        $culture = Culture::create(['nom' => 'Tomate', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'code' => 'P1', 'nom' => 'Parcelle 1', 'superficie' => 1, 'statut' => 'active']);
        $campagne = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'Campagne Tomate', 'date_debut_prevue' => '2026-01-01', 'statut' => 'en_cours',
        ]);
        $intrant = Intrant::create([
            'exploitation_id' => $exploitation->id, 'unite_id' => $unite->id, 'nom' => 'Fongicide', 'actif' => true,
            'is_phytosanitaire' => true, 'substance_active' => 'Mancozebe', 'delai_avant_recolte_jours' => 7,
        ]);

        Traitement::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'intrant_id' => $intrant->id,
            'user_id' => $gestionnaire->id,
            'produit_snapshot' => 'Fongicide',
            'substance_active_snapshot' => 'Mancozebe',
            'quantite_appliquee' => 1,
            'unite_id' => $unite->id,
            'date_traitement' => '2026-03-10',
            'dar_jours_snapshot' => 7,
            'date_recolte_autorisee' => '2026-03-17',
        ]);

        $service = app(RecolteService::class);

        $this->expectException(ValidationException::class);
        $service->declarer([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'unite_id' => $unite->id,
            'quantite' => 10,
            'date_recolte' => '2026-03-16',
        ], $gestionnaire);
    }

    public function test_recolte_autorisee_apres_dar(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = Exploitation::create([
            'nom' => 'Ferme DAR2', 'localisation' => 'Tana', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $gestionnaire->id,
        ]);
        ExploitationUser::create([
            'user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id,
            'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString(),
        ]);

        $unite = UniteMesure::create(['nom' => 'Kilogramme', 'symbole' => 'kg3', 'categorie' => 'masse', 'facteur_conversion' => 1]);
        $culture = Culture::create(['nom' => 'Laitue', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'code' => 'P2', 'nom' => 'Parcelle 2', 'superficie' => 1, 'statut' => 'active']);
        $campagne = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'Campagne Laitue', 'date_debut_prevue' => '2026-01-01', 'statut' => 'en_cours',
        ]);
        $intrant = Intrant::create([
            'exploitation_id' => $exploitation->id, 'unite_id' => $unite->id, 'nom' => 'Bio', 'actif' => true,
            'is_phytosanitaire' => true, 'substance_active' => 'Test', 'delai_avant_recolte_jours' => 7,
        ]);

        Traitement::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'intrant_id' => $intrant->id,
            'user_id' => $gestionnaire->id,
            'produit_snapshot' => 'Bio',
            'substance_active_snapshot' => 'Test',
            'quantite_appliquee' => 1,
            'unite_id' => $unite->id,
            'date_traitement' => '2026-03-10',
            'dar_jours_snapshot' => 7,
            'date_recolte_autorisee' => '2026-03-17',
        ]);

        $service = app(RecolteService::class);
        $recolte = $service->declarer([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'unite_id' => $unite->id,
            'quantite' => 10,
            'date_recolte' => '2026-03-17',
        ], $gestionnaire);

        $this->assertDatabaseHas('recoltes', ['id' => $recolte->id, 'statut' => 'en_attente']);
        $this->assertDatabaseHas('historique_recoltes', ['recolte_id' => $recolte->id, 'action' => 'declaration']);
    }
}
