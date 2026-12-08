<?php

namespace Tests\Feature;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Enums\TypeMouvementStock;
use App\Events\StockCritical;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_sortie_declenche_evenement_stock_critique_quand_seuil_atteint(): void
    {
        Event::fake([StockCritical::class]);

        $user = User::factory()->create();
        $exploitation = Exploitation::create(['nom' => 'Ferme', 'localisation' => 'Tana', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $user->id]);
        ExploitationUser::create(['user_id'=>$user->id,'exploitation_id'=>$exploitation->id,'role'=>RoleExploitation::Gestionnaire->value,'statut'=>StatutMembre::Actif->value,'date_adhesion'=>now()]);
        $unite = UniteMesure::create(['nom'=>'Kg','symbole'=>'kg','categorie'=>'masse','facteur_conversion'=>1]);
        $intrant = Intrant::create(['exploitation_id'=>$exploitation->id,'unite_id'=>$unite->id,'nom'=>'Engrais','categorie'=>'engrais','actif'=>true,'is_phytosanitaire'=>false]);
        $stock = Stock::create(['exploitation_id'=>$exploitation->id,'intrant_id'=>$intrant->id,'quantite_disponible'=>10,'seuil_alerte'=>5]);

        app(StockService::class)->enregistrerMouvement([
            'stock_id'=>$stock->id,'unite_id'=>$unite->id,'type_mouvement'=>TypeMouvementStock::Sortie->value,
            'quantite'=>6,'date_mouvement'=>now(),'motif'=>'Sortie',
        ], $user, $exploitation);

        Event::assertDispatched(StockCritical::class);
    }
}
