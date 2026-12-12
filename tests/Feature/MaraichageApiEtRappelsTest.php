<?php

namespace Tests\Feature;

use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\Parcelle;
use App\Models\TacheCulturale;
use App\Models\User;
use App\Models\Vente;
use App\Notifications\RappelTacheNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MaraichageApiEtRappelsTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $user = User::factory()->create();
        $exploitation = Exploitation::create(['nom'=>'Ferme API','localisation'=>'Zone','type'=>'maraichage','statut'=>'actif','created_by'=>$user->id,'responsable_user_id'=>$user->id]);
        $exploitation->membres()->attach($user->id,['role'=>'gestionnaire','statut'=>'actif','date_adhesion'=>now()->toDateString()]);
        $culture = Culture::create(['nom'=>'Tomate','categorie'=>'legume','cycle_moyen_jours'=>90,'actif'=>true]);
        $parcelle = Parcelle::create(['exploitation_id'=>$exploitation->id,'code'=>'P1','nom'=>'Nord','type_unite'=>'parcelle','superficie'=>1,'localisation'=>'Z','statut'=>'active']);
        $campagne = \App\Models\Campagne::create(['exploitation_id'=>$exploitation->id,'parcelle_id'=>$parcelle->id,'culture_id'=>$culture->id,'nom'=>'C1','date_debut_prevue'=>now()->toDateString(),'statut'=>'en_cours']);
        return compact('user','exploitation','culture','parcelle','campagne');
    }

    public function test_api_maraichage_crud_minimal_et_isolation(): void
    {
        extract($this->ctx());
        Sanctum::actingAs($user);

        $this->getJson('/api/exploitations/'.$exploitation->id.'/taches')->assertOk();
        $this->postJson('/api/exploitations/'.$exploitation->id.'/taches', [
            'titre'=>'Semis API','type'=>'semis','campagne_id'=>$campagne->id,'parcelle_id'=>$parcelle->id,'date_prevue'=>now()->toDateString(),'statut'=>'planifiee','priorite'=>'haute'
        ])->assertCreated()->assertJsonPath('data.titre','Semis API');
        $tacheId = TacheCulturale::value('id');
        $this->putJson('/api/exploitations/'.$exploitation->id.'/taches/'.$tacheId, [
            'titre'=>'Semis API modif','type'=>'semis','campagne_id'=>$campagne->id,'parcelle_id'=>$parcelle->id,'date_prevue'=>now()->toDateString(),'statut'=>'en_cours','priorite'=>'haute'
        ])->assertOk()->assertJsonPath('data.statut','en_cours');

        $this->postJson('/api/exploitations/'.$exploitation->id.'/varietes', ['culture_id'=>$culture->id,'nom'=>'Roma API','actif'=>true])
            ->assertCreated();
        $this->getJson('/api/exploitations/'.$exploitation->id.'/clients')->assertOk();

        $autre = User::factory()->create();
        Sanctum::actingAs($autre);
        $this->getJson('/api/exploitations/'.$exploitation->id.'/taches')->assertForbidden();
    }

    public function test_commande_rappel_taches_notifie_responsable(): void
    {
        extract($this->ctx());
        TacheCulturale::create([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'parcelle_id'=>$parcelle->id,'responsable_id'=>$user->id,'cree_par'=>$user->id,
            'titre'=>'Arrosage','type'=>'irrigation','date_prevue'=>now()->toDateString(),'rappel_le'=>now()->toDateString(),'statut'=>'planifiee','priorite'=>'normale'
        ]);

        Artisan::call('taches:notifier-rappels');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id'=>$user->id,
            'type'=>RappelTacheNotification::class,
        ]);
    }

    public function test_vente_print_et_export_csv(): void
    {
        extract($this->ctx());
        $unite = \App\Models\UniteMesure::create(['nom'=>'Kg','symbole'=>'kg','type'=>'poids','categorie'=>'masse','actif'=>true]);
        $vente = Vente::create([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'user_id'=>$user->id,'numero_document'=>'VTE-001','type_document'=>'facture',
            'date_vente'=>now()->toDateString(),'produit'=>'Tomate','quantite'=>10,'unite_id'=>$unite->id,'prix_unitaire'=>1000,'montant_total'=>10000,'statut'=>'confirmee'
        ]);

        $this->actingAs($user)->get(route('ventes.print',[$exploitation,$vente]))->assertOk()->assertSee('VTE-001');
        $this->actingAs($user)->get(route('ventes.export',$exploitation))->assertOk()->assertDownload('ventes-exploitation-'.$exploitation->id.'.csv');
    }
}
