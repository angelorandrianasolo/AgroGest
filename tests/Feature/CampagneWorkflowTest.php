<?php

namespace Tests\Feature;

use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Parcelle;
use App\Models\User;
use App\Services\CampagneService;
use App\Services\ExploitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CampagneWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_seule_campagne_en_cours_par_parcelle_et_transitions(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme C', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        $culture = Culture::create(['nom' => 'Laitue', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'nom' => 'P1', 'code' => 'P1', 'superficie' => 1, 'statut' => 'active']);

        $c1 = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'C1', 'date_debut_prevue' => now()->toDateString(), 'superficie_cultivee' => 1, 'statut' => 'planifiee', 'cree_par' => $gestionnaire->id,
        ]);
        $c2 = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'C2', 'date_debut_prevue' => now()->toDateString(), 'superficie_cultivee' => 1, 'statut' => 'planifiee', 'cree_par' => $gestionnaire->id,
        ]);

        $service = app(CampagneService::class);
        $service->demarrer($c1);
        $this->assertDatabaseHas('campagnes', ['id' => $c1->id, 'statut' => 'en_cours']);

        $this->expectException(ValidationException::class);
        $service->demarrer($c2);
    }

    public function test_campagne_terminee_est_verrouillee_en_modification_http(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme C2', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        $culture = Culture::create(['nom' => 'Chou', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'nom' => 'P2', 'code' => 'P2', 'superficie' => 1, 'statut' => 'active']);
        $campagne = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'C1', 'date_debut_prevue' => now()->toDateString(), 'superficie_cultivee' => 1, 'statut' => 'terminee', 'cree_par' => $gestionnaire->id,
        ]);

        $this->actingAs($gestionnaire)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('campagnes.update', [$exploitation, $campagne]), [
                'nom' => 'Modif', 'variete' => null, 'date_debut_prevue' => now()->toDateString(), 'date_fin_prevue' => null, 'superficie_cultivee' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('campagnes', ['id' => $campagne->id, 'nom' => 'C1']);
    }
}
