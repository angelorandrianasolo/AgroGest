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

        // Démo réaliste (idempotente)
        $kg = \App\Models\UniteMesure::where('symbole','kg')->first();
        $l = \App\Models\UniteMesure::where('symbole','L')->first();
        $tomate = \App\Models\Culture::where('nom','Tomate')->first();
        if ($kg && $l && $tomate) {
            $parcelle = \App\Models\Parcelle::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'code' => 'P-01'],
                ['nom' => 'Parcelle Nord', 'superficie' => 0.50, 'localisation' => 'Bloc A', 'statut' => 'active']
            );
            $campagne = \App\Models\Campagne::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'nom' => 'Tomate saison sèche 2026'],
                ['parcelle_id' => $parcelle->id, 'culture_id' => $tomate->id, 'variete' => 'Roma', 'date_debut_prevue' => now()->subDays(20)->toDateString(), 'date_fin_prevue' => now()->addDays(70)->toDateString(), 'superficie_cultivee' => 0.50, 'statut' => 'en_cours', 'date_debut_reelle' => now()->subDays(20)->toDateString()]
            );
            $intrant = \App\Models\Intrant::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'nom' => 'Fongicide cuivre (démo)'],
                ['unite_id' => $l->id, 'categorie' => 'phytosanitaire', 'actif' => true, 'is_phytosanitaire' => true, 'substance_active' => 'Hydroxyde de cuivre', 'delai_avant_recolte_jours' => 7]
            );
            $stock = \App\Models\Stock::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'intrant_id' => $intrant->id],
                ['quantite_disponible' => 5, 'seuil_alerte' => 1]
            );
            if ((float)$stock->quantite_disponible == 0.0) { $stock->update(['quantite_disponible' => 5, 'seuil_alerte' => 1]); }
            \App\Models\OperationFinanciere::firstOrCreate(
                ['exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'type'=>'depense','categorie'=>'intrants','montant'=>45000,'date_operation'=>now()->subDays(10)->toDateString()],
                ['description'=>'Achat intrant démo','user_id'=>$gestionnaire->id]
            );
            \App\Models\OperationFinanciere::firstOrCreate(
                ['exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'type'=>'recette','categorie'=>'vente','montant'=>120000,'date_operation'=>now()->subDays(1)->toDateString()],
                ['description'=>'Vente récolte démo','user_id'=>$gestionnaire->id]
            );

            // Affectation agent (démo)
            $agentUser = User::where('email','agent@agrogest.test')->first();
            if ($agentUser) {
                \Illuminate\Support\Facades\DB::table('campagne_user')->updateOrInsert([
                    'campagne_id' => $campagne->id,
                    'user_id' => $agentUser->id,
                ], [
                    'affecte_par' => $gestionnaire->id,
                    'affecte_le' => now(),
                    'actif' => true,
                    'peut_enregistrer_activites' => true,
                    'peut_enregistrer_traitements' => true,
                    'peut_declarer_recoltes' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]);
            }

            // Activité démo
            \App\Models\Activite::firstOrCreate([
                'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'type'=>'arrosage','date_activite'=>now()->subDays(3)->toDateString()
            ],[
                'user_id'=>$gestionnaire->id,'description'=>'Arrosage matinal du bloc A','cout'=>0
            ]);

            // Observation démo
            \App\Models\ObservationCampagne::firstOrCreate([
                'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'date_observation'=>now()->subDays(2)->toDateString(),'description'=>'Floraison. Plants vigoureux, pas de symptôme majeur.'
            ],[
                'user_id'=>$agentUser?->id ?? $gestionnaire->id,'gravite'=>'faible'
            ]);

            // Prévision versionnée démo
            $existingPrev = \App\Models\PrevisionRecolte::where('campagne_id',$campagne->id)->first();
            if (!$existingPrev) {
                \App\Models\PrevisionRecolte::create([
                    'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'unite_id'=>$kg->id,'user_id'=>$gestionnaire->id,
                    'numero_version'=>1,'quantite_prevue'=>300,'date_recolte_prevue'=>now()->addDays(50)->toDateString(),'cree_le'=>now(),
                ]);
            }

            // Récolte en attente démo (pas de traitement actif bloquant)
            \App\Models\Recolte::firstOrCreate([
                'exploitation_id'=>$exploitation->id,'campagne_id'=>$campagne->id,'date_recolte'=>now()->subDays(1)->toDateString(),'quantite'=>25,'unite_id'=>$kg->id
            ],[
                'user_id'=>$agentUser?->id ?? $gestionnaire->id,'statut'=>'en_attente'
            ]);
        }
    }
}
