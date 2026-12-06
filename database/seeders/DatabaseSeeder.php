<?php

namespace Database\Seeders;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\UniteMesure;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'nom' => 'Admin Plateforme',
            'email' => 'admin@agrogest.test',
            'password' => Hash::make('password'),
            'is_platform_admin' => true,
            'statut' => 'actif',
        ]);

        $gestionnaire = User::create([
            'nom' => 'Gestionnaire Demo',
            'email' => 'gestionnaire@agrogest.test',
            'password' => Hash::make('password'),
            'is_platform_admin' => false,
            'statut' => 'actif',
        ]);

        $agent = User::create([
            'nom' => 'Agent Demo',
            'email' => 'agent@agrogest.test',
            'password' => Hash::make('password'),
            'is_platform_admin' => false,
            'statut' => 'actif',
        ]);

        $exploitation = Exploitation::create([
            'nom' => 'Ferme Maraichere Andoharanofotsy',
            'localisation' => 'Antananarivo',
            'type' => 'maraichage',
            'superficie' => 2.50,
            'statut' => 'actif',
            'created_by' => $gestionnaire->id,
        ]);

        ExploitationUser::create([
            'user_id' => $gestionnaire->id,
            'exploitation_id' => $exploitation->id,
            'role' => RoleExploitation::Gestionnaire->value,
            'statut' => StatutMembre::Actif->value,
            'date_adhesion' => now()->toDateString(),
        ]);

        ExploitationUser::create([
            'user_id' => $agent->id,
            'exploitation_id' => $exploitation->id,
            'role' => RoleExploitation::Agent->value,
            'statut' => StatutMembre::Actif->value,
            'date_adhesion' => now()->toDateString(),
        ]);

        foreach ([
            ['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1],
            ['nom' => 'Gramme', 'symbole' => 'g', 'categorie' => 'masse', 'facteur_conversion' => 0.001],
            ['nom' => 'Litre', 'symbole' => 'L', 'categorie' => 'volume', 'facteur_conversion' => 1],
            ['nom' => 'Millilitre', 'symbole' => 'mL', 'categorie' => 'volume', 'facteur_conversion' => 0.001],
            ['nom' => 'Pièce', 'symbole' => 'pc', 'categorie' => 'nombre', 'facteur_conversion' => 1],
        ] as $u) {
            UniteMesure::create($u);
        }

        foreach (['Tomate', 'Laitue', 'Carotte', 'Chou', 'Oignon'] as $nom) {
            Culture::create(['nom' => $nom, 'actif' => true]);
        }
    }
}
