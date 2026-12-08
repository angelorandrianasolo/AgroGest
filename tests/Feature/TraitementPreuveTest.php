<?php

namespace Tests\Feature;

use App\Models\Campagne;
use App\Models\Culture;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Parcelle;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\ExploitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TraitementPreuveTest extends TestCase
{
    use RefreshDatabase;

    public function test_traitement_stocke_avec_photo_preuve_optionnelle(): void
    {
        Storage::fake('public');
        $gestionnaire = User::factory()->create();
        $exploitation = app(ExploitationService::class)->creer([
            'nom' => 'Ferme T', 'localisation' => 'Zone', 'type' => 'maraichage', 'superficie' => 2, 'statut' => 'actif',
        ], $gestionnaire);
        $unite = UniteMesure::create(['nom'=>'Litre','symbole'=>'L','categorie'=>'volume','facteur_conversion'=>1]);
        $culture = Culture::create(['nom'=>'Tomate','actif'=>true]);
        $parcelle = Parcelle::create(['exploitation_id'=>$exploitation->id,'nom'=>'P1','code'=>'P1','superficie'=>1,'statut'=>'active']);
        $campagne = Campagne::create(['exploitation_id'=>$exploitation->id,'parcelle_id'=>$parcelle->id,'culture_id'=>$culture->id,'nom'=>'C1','date_debut_prevue'=>now()->toDateString(),'superficie_cultivee'=>1,'statut'=>'en_cours','cree_par'=>$gestionnaire->id]);
        $intrant = Intrant::create(['exploitation_id'=>$exploitation->id,'unite_id'=>$unite->id,'nom'=>'Phyto','categorie'=>'phyto','actif'=>true,'is_phytosanitaire'=>true,'delai_avant_recolte_jours'=>3]);
        Stock::create(['exploitation_id'=>$exploitation->id,'intrant_id'=>$intrant->id,'quantite_disponible'=>10,'seuil_alerte'=>1]);

        $file = UploadedFile::fake()->create('etiquette.jpg', 100, 'image/jpeg');

        $this->actingAs($gestionnaire)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post(route('traitements.store', $exploitation), [
                'campagne_id' => $campagne->id,
                'intrant_id' => $intrant->id,
                'unite_id' => $unite->id,
                'quantite_appliquee' => 1,
                'date_traitement' => now()->toDateString(),
                'photo_preuve' => $file,
            ])->assertRedirect();

        $traitement = \App\Models\Traitement::first();
        $this->assertNotNull($traitement->photo_preuve_path);
        Storage::disk('public')->assertExists($traitement->photo_preuve_path);
        $this->assertEquals(now()->addDays(3)->toDateString(), $traitement->date_recolte_autorisee->toDateString());
    }
}
