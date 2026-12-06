<?php

namespace Tests\Feature;

use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Parcelle;
use App\Models\Culture;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\ExploitationService;
use App\Services\TraitementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationRulesTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $gestionnaire = User::factory()->create();
        $agent = User::factory()->create();
        $exploitation = Exploitation::create(['nom'=>'Ferme','localisation'=>'Tana','type'=>'maraichage','statut'=>'actif','created_by'=>$gestionnaire->id]);
        ExploitationUser::create(['user_id'=>$gestionnaire->id,'exploitation_id'=>$exploitation->id,'role'=>'gestionnaire','statut'=>'actif']);
        ExploitationUser::create(['user_id'=>$agent->id,'exploitation_id'=>$exploitation->id,'role'=>'agent','statut'=>'actif']);
        $culture = Culture::create(['nom'=>'Tomate','actif'=>true]);
        $parcelle = Parcelle::create(['exploitation_id'=>$exploitation->id,'code'=>'P1','nom'=>'Parcelle 1','superficie'=>1,'statut'=>'active']);
        $campagne = Campagne::create(['exploitation_id'=>$exploitation->id,'parcelle_id'=>$parcelle->id,'culture_id'=>$culture->id,'nom'=>'C1','date_debut_prevue'=>now()->toDateString(),'statut'=>'en_cours']);
        return compact('gestionnaire','agent','exploitation','campagne');
    }

    public function test_ajout_membre_existant_seulement_et_pas_de_doublon(): void
    {
        $b = $this->base();
        $service = app(ExploitationService::class);
        $nouveau = User::factory()->create(['email'=>'nouveau@test.local']);

        $service->ajouterMembre($b['exploitation'], $nouveau, 'agent');
        $this->assertDatabaseHas('exploitation_user', ['exploitation_id'=>$b['exploitation']->id,'user_id'=>$nouveau->id]);

        $this->expectException(ValidationException::class);
        $service->ajouterMembre($b['exploitation'], $nouveau, 'agent');
    }

    public function test_impossible_de_desactiver_le_dernier_gestionnaire_actif(): void
    {
        $b = $this->base();
        $service = app(ExploitationService::class);
        $this->expectException(ValidationException::class);
        $service->changerRole($b['exploitation'], $b['gestionnaire'], 'agent', 'actif');
    }

    public function test_agent_non_affecte_ne_peut_pas_declarer_recolte(): void
    {
        $b = $this->base();
        $unite = UniteMesure::create(['nom'=>'Kilogramme','symbole'=>'kg','categorie'=>'masse','facteur_conversion'=>1]);
        Sanctum::actingAs($b['agent']);
        $response = $this->postJson('/api/exploitations/'.$b['exploitation']->id.'/recoltes', [
            'campagne_id' => $b['campagne']->id,
            'unite_id' => $unite->id,
            'quantite' => 10,
            'date_recolte' => now()->toDateString(),
        ]);
        $response->assertStatus(403);
    }

    public function test_dar_manquant_refuse_traitement(): void
    {
        $b = $this->base();
        $unite = UniteMesure::create(['nom'=>'Litre','symbole'=>'L','categorie'=>'volume','facteur_conversion'=>1]);
        $intrant = Intrant::create([
            'exploitation_id'=>$b['exploitation']->id,'unite_id'=>$unite->id,'nom'=>'Phyto sans DAR',
            'categorie'=>'phytosanitaire','actif'=>true,'is_phytosanitaire'=>true,'delai_avant_recolte_jours'=>null,
        ]);

        $this->expectException(ValidationException::class);
        app(TraitementService::class)->enregistrer([
            'exploitation_id'=>$b['exploitation']->id,
            'campagne_id'=>$b['campagne']->id,
            'intrant_id'=>$intrant->id,
            'unite_id'=>$unite->id,
            'quantite_appliquee'=>1,
            'date_traitement'=>now()->toDateString(),
        ], $b['gestionnaire']);
    }
}
