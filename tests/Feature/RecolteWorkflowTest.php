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
use App\Models\Recolte;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\RecolteService;
use App\Services\TraitementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecolteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function contexte(): array
    {
        $gestionnaire = User::factory()->create();
        $auteur = User::factory()->create();
        $exploitation = Exploitation::create(['nom' => 'Ferme W', 'localisation' => 'Tana', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $gestionnaire->id]);
        foreach ([[$gestionnaire, RoleExploitation::Gestionnaire->value], [$auteur, RoleExploitation::Agent->value]] as [$u,$role]) {
            ExploitationUser::create(['user_id'=>$u->id,'exploitation_id'=>$exploitation->id,'role'=>$role,'statut'=>StatutMembre::Actif->value,'date_adhesion'=>now()]);
        }
        $unite = UniteMesure::create(['nom'=>'Kilogramme','symbole'=>'kg','categorie'=>'masse','facteur_conversion'=>1]);
        $culture = Culture::create(['nom'=>'Tomate','actif'=>true]);
        $parcelle = Parcelle::create(['exploitation_id'=>$exploitation->id,'code'=>'P1','nom'=>'P1','superficie'=>1,'statut'=>'active']);
        $campagne = Campagne::create(['exploitation_id'=>$exploitation->id,'parcelle_id'=>$parcelle->id,'culture_id'=>$culture->id,'nom'=>'C1','date_debut_prevue'=>now()->subDays(30),'superficie_cultivee'=>1,'statut'=>'en_cours']);
        $auteur->campagnesAffectees()->attach($campagne->id, ['actif'=>true,'peut_declarer_recoltes'=>true,'peut_enregistrer_activites'=>true,'peut_enregistrer_traitements'=>false]);

        $intrant = Intrant::create(['exploitation_id'=>$exploitation->id,'unite_id'=>$unite->id,'nom'=>'Phyto','categorie'=>'phyto','actif'=>true,'is_phytosanitaire'=>true,'delai_avant_recolte_jours'=>7]);
        Stock::create(['exploitation_id'=>$exploitation->id,'intrant_id'=>$intrant->id,'quantite_disponible'=>100,'seuil_alerte'=>5]);
        app(TraitementService::class)->enregistrer([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'intrant_id'=>$intrant->id,'unite_id'=>$unite->id,
            'quantite_appliquee'=>1,'date_traitement'=>now()->subDays(1)->toDateString(),
        ], $gestionnaire);

        return compact('gestionnaire','auteur','exploitation','campagne','unite');
    }

    public function test_workflow_recolte_complet_et_dar_a_la_validation(): void
    {
        extract($this->contexte());
        $service = app(RecolteService::class);

        $recolte = $service->declarer([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'unite_id'=>$unite->id,'quantite'=>10,'date_recolte'=>now()->addDays(8)->toDateString(),
        ], $auteur);
        $this->assertEquals('en_attente', $recolte->statut->value);

        $service->rejeter($recolte, $gestionnaire, 'Poids incohérent');
        $this->assertDatabaseHas('recoltes', ['id'=>$recolte->id,'statut'=>'rejetee']);

        $recolte = $recolte->fresh();
        $service->resoumettre($recolte, $auteur, ['quantite'=>12]);
        $this->assertDatabaseHas('recoltes', ['id'=>$recolte->id,'statut'=>'en_attente','quantite'=>12.000]);

        $recolte = $recolte->fresh();
        $service->valider($recolte, $gestionnaire);
        $this->assertDatabaseHas('recoltes', ['id'=>$recolte->id,'statut'=>'validee']);

        $recolte = $recolte->fresh();
        $service->corrigerValidee($recolte, $gestionnaire, ['quantite'=>11], 'Correction balance');
        $this->assertDatabaseHas('recoltes', ['id'=>$recolte->id,'statut'=>'validee','quantite'=>11.000]);
        $this->assertDatabaseHas('historique_recoltes', ['recolte_id'=>$recolte->id,'action'=>'correction']);

        // DAR encore bloquant sur une nouvelle déclaration
        $this->expectException(ValidationException::class);
        $service->declarer([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'unite_id'=>$unite->id,'quantite'=>5,'date_recolte'=>now()->addDays(2)->toDateString(),
        ], $auteur);
    }

    public function test_annulation_recolte_en_attente(): void
    {
        extract($this->contexte());
        $service = app(RecolteService::class);
        $recolte = $service->declarer([
            'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'unite_id'=>$unite->id,'quantite'=>9,'date_recolte'=>now()->addDays(8)->toDateString(),
        ], $auteur);
        $service->annuler($recolte, $auteur, 'Erreur de saisie');
        $this->assertDatabaseHas('recoltes', ['id'=>$recolte->id,'statut'=>'annulee']);
        $this->assertDatabaseHas('historique_recoltes', ['recolte_id'=>$recolte->id,'action'=>'annulation']);
    }
}
