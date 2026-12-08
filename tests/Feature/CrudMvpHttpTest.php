<?php

namespace Tests\Feature;

use App\Models\Campagne;
use App\Models\Culture;
use App\Models\ExploitationUser;
use App\Models\Parcelle;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\ExploitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudMvpHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_gestionnaire_peut_modifier_exploitation_et_parcelle(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme CRUD', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'nom' => 'P1', 'code' => 'P1', 'superficie' => 1, 'statut' => 'active']);

        $this->actingAs($gestionnaire)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('exploitations.update', $exploitation), [
                'nom' => 'Ferme CRUD modifiée', 'localisation' => 'Zone B', 'type' => 'mixte', 'superficie' => 3, 'statut' => 'actif',
            ])->assertRedirect();

        $this->assertDatabaseHas('exploitations', ['id' => $exploitation->id, 'nom' => 'Ferme CRUD modifiée']);

        $this->actingAs($gestionnaire)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('parcelles.update', [$exploitation, $parcelle]), [
                'code' => 'P1B', 'nom' => 'Parcelle 1B', 'type_unite' => 'parcelle', 'superficie' => 1.5, 'localisation' => 'Nord', 'statut' => 'active',
            ])->assertRedirect();

        $this->assertDatabaseHas('parcelles', ['id' => $parcelle->id, 'nom' => 'Parcelle 1B']);
    }

    public function test_agent_ne_peut_pas_modifier_exploitation(): void
    {
        $gestionnaire = User::factory()->create();
        $agent = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme CRUD', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        ExploitationUser::create(['exploitation_id' => $exploitation->id, 'user_id' => $agent->id, 'role' => 'agent', 'statut' => 'actif', 'date_adhesion' => now()]);

        $this->actingAs($agent)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('exploitations.update', $exploitation), [
                'nom' => 'Hack', 'localisation' => 'X', 'type' => 'x', 'superficie' => 1, 'statut' => 'actif',
            ])->assertForbidden();
    }

    public function test_observation_modification_reservee_auteur_ou_gestionnaire(): void
    {
        $gestionnaire = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme Obs', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        $culture = Culture::create(['nom' => 'Tomate test', 'actif' => true]);
        $unite = UniteMesure::create(['nom' => 'Hectare', 'symbole' => 'ha', 'categorie' => 'surface', 'facteur_conversion' => 1]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'nom' => 'P1', 'code' => 'P1', 'superficie' => 1, 'statut' => 'active']);
        $campagne = Campagne::create([
            'exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id,
            'nom' => 'Campagne 1', 'date_debut_prevue' => now()->toDateString(), 'superficie_cultivee' => 1, 'statut' => 'planifiee', 'cree_par' => $gestionnaire->id,
        ]);
        $agent = User::factory()->create();
        $autre = User::factory()->create();
        ExploitationUser::create(['exploitation_id' => $exploitation->id, 'user_id' => $agent->id, 'role' => 'agent', 'statut' => 'actif', 'date_adhesion' => now()]);
        ExploitationUser::create(['exploitation_id' => $exploitation->id, 'user_id' => $autre->id, 'role' => 'agent', 'statut' => 'actif', 'date_adhesion' => now()]);
        $agent->campagnesAffectees()->attach($campagne->id, ['actif' => true, 'peut_enregistrer_activites' => true, 'peut_enregistrer_traitements' => false, 'peut_declarer_recoltes' => false]);
        $autre->campagnesAffectees()->attach($campagne->id, ['actif' => true, 'peut_enregistrer_activites' => true, 'peut_enregistrer_traitements' => false, 'peut_declarer_recoltes' => false]);

        $obs = \App\Models\ObservationCampagne::create([
            'exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'user_id' => $agent->id,
            'date_observation' => now()->toDateString(), 'gravite' => 'faible', 'description' => 'Initiale',
        ]);

        $this->actingAs($autre)->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('observations.update', [$exploitation, $obs]), [
                'date_observation' => now()->toDateString(), 'gravite' => 'elevee', 'description' => 'Interdit',
            ])->assertForbidden();

        $this->actingAs($agent)->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('observations.update', [$exploitation, $obs]), [
                'date_observation' => now()->toDateString(), 'gravite' => 'moyenne', 'description' => 'OK auteur',
            ])->assertRedirect();

        $this->assertDatabaseHas('observations_campagne', ['id' => $obs->id, 'description' => 'OK auteur']);
    }
}
