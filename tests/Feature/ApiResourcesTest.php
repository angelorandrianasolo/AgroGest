<?php

namespace Tests\Feature;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Parcelle;
use App\Models\UniteMesure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_parcelles_et_campagnes_respectent_auth_et_tenant(): void
    {
        $gestionnaire = User::create(['nom' => 'Gest', 'email' => 'g@example.com', 'password' => Hash::make('password'), 'statut' => 'actif']);
        $autre = User::create(['nom' => 'Autre', 'email' => 'a@example.com', 'password' => Hash::make('password'), 'statut' => 'actif']);

        $exploitation = Exploitation::create(['nom' => 'Ferme', 'type' => 'maraichage', 'localisation' => 'Tana', 'statut' => 'actif', 'created_by' => $gestionnaire->id]);
        $exploitationB = Exploitation::create(['nom' => 'Ferme B', 'type' => 'maraichage', 'localisation' => 'Tana', 'statut' => 'actif', 'created_by' => $autre->id]);

        ExploitationUser::create(['user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id, 'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString()]);
        ExploitationUser::create(['user_id' => $autre->id, 'exploitation_id' => $exploitationB->id, 'role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->toDateString()]);

        $culture = Culture::create(['nom' => 'Tomate', 'actif' => true]);
        $parcelle = Parcelle::create(['exploitation_id' => $exploitation->id, 'code' => 'P1', 'nom' => 'Nord', 'superficie' => 1, 'statut' => 'active']);
        Campagne::create(['exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'culture_id' => $culture->id, 'nom' => 'Campagne test', 'date_debut_prevue' => now()->toDateString(), 'statut' => 'en_cours']);

        $this->getJson('/api/exploitations/'.$exploitation->id.'/parcelles')->assertStatus(401);

        $this->actingAs($gestionnaire)
            ->getJson('/api/exploitations/'.$exploitation->id.'/parcelles')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'P1');

        $this->actingAs($gestionnaire)
            ->getJson('/api/exploitations/'.$exploitationB->id.'/campagnes')
            ->assertStatus(403);

        $this->actingAs($gestionnaire)
            ->putJson('/api/exploitations/'.$exploitation->id.'/parcelles/'.$parcelle->id, [
                'code' => 'P1B', 'nom' => 'Nord B', 'type_unite' => 'parcelle', 'superficie' => 1.2, 'localisation' => 'Zone', 'statut' => 'active',
            ])
            ->assertOk()
            ->assertJsonPath('data.code', 'P1B');

        $this->actingAs($autre)
            ->putJson('/api/exploitations/'.$exploitation->id.'/parcelles/'.$parcelle->id, [
                'code' => 'X', 'nom' => 'Hack', 'superficie' => 1, 'localisation' => 'X', 'statut' => 'active',
            ])
            ->assertStatus(403);
    }
}
