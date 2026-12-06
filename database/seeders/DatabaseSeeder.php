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
        $admin = User::updateOrCreate(
            ['email' => 'admin@agrogest.test'],
            [
                'nom' => 'Admin Plateforme',
                'password' => Hash::make('password'),
                'is_platform_admin' => true,
                'statut' => 'actif',
            ]
        );

        $gestionnaire = User::updateOrCreate(
            ['email' => 'gestionnaire@agrogest.test'],
            [
                'nom' => 'Gestionnaire Demo',
                'password' => Hash::make('password'),
                'is_platform_admin' => false,
                'statut' => 'actif',
            ]
        );

        $agent = User::updateOrCreate(
            ['email' => 'agent@agrogest.test'],
            [
                'nom' => 'Agent Demo',
                'password' => Hash::make('password'),
                'is_platform_admin' => false,
                'statut' => 'actif',
            ]
        );

        $exploitation = Exploitation::firstOrCreate(
            ['nom' => 'Ferme Maraichere Andoharanofotsy', 'created_by' => $gestionnaire->id],
            [
                'localisation' => 'Antananarivo',
                'type' => 'maraichage',
                'superficie' => 2.50,
                'statut' => 'actif',
            ]
        );

        ExploitationUser::firstOrCreate([
            'user_id' => $gestionnaire->id,
            'exploitation_id' => $exploitation->id,
        ], [
            'role' => RoleExploitation::Gestionnaire->value,
            'statut' => StatutMembre::Actif->value,
            'date_adhesion' => now()->toDateString(),
        ]);

        ExploitationUser::firstOrCreate([
            'user_id' => $agent->id,
            'exploitation_id' => $exploitation->id,
        ], [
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
            UniteMesure::firstOrCreate(['symbole' => $u['symbole']], $u);
        }

        foreach (['Tomate', 'Laitue', 'Carotte', 'Chou', 'Oignon'] as $nom) {
            Culture::firstOrCreate(['nom' => $nom], ['actif' => true]);
        }
    }
}
