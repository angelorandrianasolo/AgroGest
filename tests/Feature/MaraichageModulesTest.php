<?php

namespace Tests\Feature;

use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\Parcelle;
use App\Models\Recolte;
use App\Models\UniteMesure;
use App\Models\User;
use App\Models\Variete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaraichageModulesTest extends TestCase
{
    use RefreshDatabase;

    private function gestionnaireAvecExploitation(): array
    {
        $user = User::factory()->create();
        $exploitation = Exploitation::create([
            'nom' => 'Ferme Test', 'localisation' => 'Zone', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $user->id, 'responsable_user_id' => $user->id,
        ]);
        $exploitation->membres()->attach($user->id, ['role' => 'gestionnaire', 'statut' => 'actif', 'date_adhesion' => now()->toDateString()]);
        $culture = Culture::create(['nom' => 'Tomate', 'categorie' => 'legume', 'cycle_moyen_jours' => 90, 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id'=>$exploitation->id,'code'=>'P1','nom'=>'Nord','type_unite'=>'parcelle','superficie'=>1,'localisation'=>'Z','statut'=>'active']);
        return compact('user','exploitation','culture','parcelle');
    }

    public function test_gestionnaire_peut_creer_modules_maraichage(): void
    {
        extract($this->gestionnaireAvecExploitation());
        $unite = UniteMesure::create(['nom'=>'Litre','symbole'=>'L','type'=>'volume','categorie'=>'volume','actif'=>true]);
        $campagne = \App\Models\Campagne::create([
            'exploitation_id'=>$exploitation->id,'parcelle_id'=>$parcelle->id,'culture_id'=>$culture->id,'nom'=>'Campagne T','date_debut_prevue'=>now()->toDateString(),'statut'=>'planifiee'
        ]);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
        $this->actingAs($user)->post(route('varietes.store',$exploitation), [
            'culture_id'=>$culture->id,'nom'=>'Roma','cycle_jours'=>'75','actif'=>1
        ])->assertRedirect();
        $this->assertDatabaseHas('varietes',['nom'=>'Roma','exploitation_id'=>$exploitation->id]);

        $this->actingAs($user)->post(route('taches.store',$exploitation), [
            'titre'=>'Semis','type'=>'semis','campagne_id'=>$campagne->id,'parcelle_id'=>$parcelle->id,'date_prevue'=>now()->toDateString(),'statut'=>'planifiee','priorite'=>'haute'
        ])->assertRedirect();
        $this->assertDatabaseHas('taches_culturales',['titre'=>'Semis','exploitation_id'=>$exploitation->id]);

        $this->actingAs($user)->post(route('sanitaire.store',$exploitation), [
            'campagne_id'=>$campagne->id,'date_observation'=>now()->toDateString(),'type_probleme'=>'ravageur','niveau_gravite'=>'moyen','statut'=>'ouvert','organisme_nuisible'=>'Pucerons'
        ])->assertRedirect();
        $this->assertDatabaseHas('surveillances_sanitaires',['organisme_nuisible'=>'Pucerons']);

        $this->actingAs($user)->post(route('irrigations.store',$exploitation), [
            'campagne_id'=>$campagne->id,'parcelle_id'=>$parcelle->id,'date_irrigation'=>now()->toDateString(),'volume_eau'=>100,'unite_id'=>$unite->id,'duree_minutes'=>30
        ])->assertRedirect();
        $this->assertDatabaseHas('irrigations',['exploitation_id'=>$exploitation->id]);

        $this->actingAs($user)->post(route('clients.store',$exploitation), ['nom'=>'Client A','type'=>'marche','actif'=>1])->assertRedirect();
        $clientId = \App\Models\Client::where('nom','Client A')->value('id');

        $recolte = Recolte::create([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'date_recolte'=>now()->toDateString(),'quantite'=>50,'unite_id'=>$unite->id,'statut_validation'=>'validee','validee_par'=>$user->id,'saisie_par'=>$user->id,'user_id'=>$user->id
        ]);
        $this->actingAs($user)->post(route('ventes.store',$exploitation), [
            'type_document'=>'vente','date_vente'=>now()->toDateString(),'client_id'=>$clientId,'campagne_id'=>$campagne->id,'recolte_id'=>$recolte->id,
            'produit'=>'Tomate','quantite'=>10,'unite_id'=>$unite->id,'prix_unitaire'=>1000,'statut'=>'payee','enregistrer_recette'=>1
        ])->assertRedirect();
        $this->assertDatabaseHas('ventes',['produit'=>'Tomate','exploitation_id'=>$exploitation->id]);
        $this->assertDatabaseHas('operations_financieres',['categorie'=>'vente','exploitation_id'=>$exploitation->id]);

        $this->actingAs($user)->post(route('lots.store',$exploitation), [
            'recolte_id'=>$recolte->id,'quantite'=>10,'unite_id'=>$unite->id,'calibre'=>'Moyen','qualite'=>'A','statut'=>'stocke'
        ])->assertRedirect();
        $this->assertDatabaseHas('lots_recoltes',['recolte_id'=>$recolte->id,'calibre'=>'Moyen']);
    }

    public function test_agent_autre_exploitation_ne_peut_pas_acceder_modules(): void
    {
        extract($this->gestionnaireAvecExploitation());
        $autre = User::factory()->create();
        $this->actingAs($autre)->get(route('taches.index',$exploitation))->assertForbidden();
        $this->actingAs($autre)->get(route('ventes.index',$exploitation))->assertForbidden();
    }
}
