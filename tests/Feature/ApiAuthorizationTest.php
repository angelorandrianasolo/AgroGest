<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Intrant;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_other_exploitation_stocks(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $expA = Exploitation::create(['nom' => 'A', 'localisation' => 'X', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $userA->id]);
        $expB = Exploitation::create(['nom' => 'B', 'localisation' => 'Y', 'type' => 'maraichage', 'statut' => 'actif', 'created_by' => $userB->id]);
        ExploitationUser::create(['user_id'=>$userA->id,'exploitation_id'=>$expA->id,'role'=>'gestionnaire','statut'=>'actif']);
        ExploitationUser::create(['user_id'=>$userB->id,'exploitation_id'=>$expB->id,'role'=>'gestionnaire','statut'=>'actif']);

        $unite = UniteMesure::create(['nom'=>'Kilogramme','symbole'=>'kg','type'=>'masse','categorie'=>'poids','actif'=>true]);
        $intrant = Intrant::create(['exploitation_id'=>$expB->id,'unite_id'=>$unite->id,'nom'=>'Engrais','categorie'=>'engrais','actif'=>true,'is_phytosanitaire'=>false]);
        Stock::create(['exploitation_id'=>$expB->id,'intrant_id'=>$intrant->id,'quantite_disponible'=>10,'seuil_alerte'=>2]);

        Sanctum::actingAs($userA);
        $response = $this->getJson('/api/exploitations/'.$expB->id.'/stocks');
        $response->assertStatus(403);
    }

    public function test_unauthenticated_api_is_rejected(): void
    {
        $response = $this->getJson('/api/exploitations/1/stocks');
        $response->assertStatus(401);
    }
}
