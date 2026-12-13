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
        // --- 3 profils utilisateurs avec noms distincts (pas les mêmes que par défaut) ---
        $admin = User::updateOrCreate(
            ['email' => 'admin@agrogest.test'],
            [
                'nom' => 'Admin Plateau',
                'password' => Hash::make('password'),
                'is_platform_admin' => true,
                'statut' => 'actif',
            ]
        );

        $gestionnaire = User::updateOrCreate(
            ['email' => 'gestionnaire@agrogest.test'],
            [
                'nom' => 'Solo Gestion',
                'password' => Hash::make('password'),
                'is_platform_admin' => false,
                'statut' => 'actif',
            ]
        );

        $agent1 = User::updateOrCreate(
            ['email' => 'agent1@agrogest.test'],
            [
                'nom' => 'Agent Terrain',
                'password' => Hash::make('password'),
                'is_platform_admin' => false,
                'statut' => 'actif',
            ]
        );

        // --- 3 exploitations différentes avec noms/localisations/types variés ---
        // Point 33 : ne pas reprendre exactement les mêmes exploitations
        $exploitationNames = [
            ['nom' => 'Ferme1', 'localisation' => 'RegionA', 'type' => 'maraichage', 'superficie' => 3.5],
            ['nom' => 'Ferme2', 'localisation' => 'RegionB', 'type' => 'fruitier', 'superficie' => 5.2],
            ['nom' => 'Ferme3', 'localisation' => 'RegionC', 'type' => 'biologique', 'superficie' => 2.8],
        ];

        $exploitations = [];
        foreach ($exploitationNames as $exp) {
            $exploitations[] = Exploitation::firstOrCreate(
                ['nom' => $exp['nom'], 'created_by' => $gestionnaire->id],
                [
                    'localisation' => $exp['localisation'],
                    'type' => $exp['type'],
                    'superficie' => $exp['superficie'],
                    'statut' => 'actif',
                ]
            );
        }

        // --- Association gestionnaire/agent par exploitation ---
        foreach ($exploitations as $idx => $exploitation) {
            ExploitationUser::firstOrCreate(
                ['user_id' => $gestionnaire->id, 'exploitation_id' => $exploitation->id],
                [
                    'role' => RoleExploitation::Gestionnaire->value,
                    'statut' => StatutMembre::Actif->value,
                    'date_adhesion' => now()->subDays(60 * ($idx + 1))->toDateString(),
                ]
            );

            // Agents différents par exploitation
            $agentEmails = ['agent1@agrogest.test', 'agent2@agrogest.test', 'agent3@agrogest.test'];
            $agentEmail = $agentEmails[$idx];
            $userAgent = User::where('email', $agentEmail)->first();
            if ($userAgent) {
                ExploitationUser::firstOrCreate(
                    ['user_id' => $userAgent->id, 'exploitation_id' => $exploitation->id],
                    [
                        'role' => RoleExploitation::Agent->value,
                        'statut' => StatutMembre::Actif->value,
                        'date_adhesion' => now()->subDays(20 * ($idx + 1))->toDateString(),
                    ]
                );
            }
        }

        // --- Unités de mesure ---
        $uniteDefinitions = [
            ['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1],
            ['nom' => 'Gramme', 'symbole' => 'g', 'categorie' => 'masse', 'facteur_conversion' => 0.001],
            ['nom' => 'Litre', 'symbole' => 'L', 'categorie' => 'volume', 'facteur_conversion' => 1],
            ['nom' => 'Millilitre', 'symbole' => 'mL', 'categorie' => 'volume', 'facteur_conversion' => 0.001],
            ['nom' => 'Pièce', 'symbole' => 'pc', 'categorie' => 'nombre', 'facteur_conversion' => 1],
        ];
        foreach ($uniteDefinitions as $u) {
            UniteMesure::firstOrCreate(['symbole' => $u['symbole']], ['nom' => $u['nom'], 'categorie' => $u['categorie'], 'facteur_conversion' => $u['facteur_conversion']]);
        }

        // Unité par défaut pour les données de démo (les ids ne sont pas garantis à 1).
        $uniteDefautId = UniteMesure::where('symbole', 'kg')->value('id') ?? UniteMesure::query()->value('id');

        // --- Cultures variées (pas que Tomate/Laitue/Carotte/Chou/Oignon) ---
        $cultureDefs = [
            ['nom' => 'Tomate', 'actif' => true],
            ['nom' => 'Laitue', 'actif' => true],
            ['nom' => 'Carotte', 'actif' => true],
            ['nom' => 'Chou kale', 'actif' => true],
            ['nom' => 'Poivron', 'actif' => true],
            ['nom' => 'Aubergine', 'actif' => true],
            ['nom' => 'Betterave', 'actif' => true],
        ];
        foreach ($cultureDefs as $cd) {
            Culture::firstOrCreate(['nom' => $cd['nom']], ['actif' => $cd['actif']]);
        }

        // --- Parcelles par exploitation (2 par exploitation, codes & situations variés) ---
        $culturesActives = Culture::where('actif', true)->pluck('id')->toArray();

        foreach ($exploitations as $idx => $exploitation) {
            // 2 parcelles par exploitation
            for ($p = 1; $p <= 2; $p++) {
                $codeLetter = chr(64 + $p); // A, B
                $superficie = 0.5 + $idx * 0.5 + $p * 0.2;

                $parcelle = \App\Models\Parcelle::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'code' => 'P' . $p],
                    [
                        'nom' => 'Parcelle ' . $codeLetter . ' - Exo' . ($idx + 1),
                        'superficie' => $superficie,
                        'localisation' => 'Bloc ' . $p . ' Exp' . ($idx + 1),
                        'statut' => ($p == 1) ? 'active' : 'en_repos',
                    ]
                );

                // Campagne par parcelle (une seule en_cours par parcelle contrainte DB)
                $cultureId = $culturesActives[array_rand($culturesActives)];
                $varietes = ['Roma', 'Cerise', 'Hybride', 'Classique', 'Bio'];
                $dateDebut = now()->copy()->subDays(20 + $idx * 15);
                $dateFin = $dateDebut->copy()->addDays(60 + $idx * 20);

                $campagne = \App\Models\Campagne::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'nom' => 'Campagne ' . ($idx + 1) . ' Saison ' . ($idx + 1)],
                    [
                        'parcelle_id' => $parcelle->id,
                        'culture_id' => $cultureId,
                        'variete' => $varietes[array_rand($varietes)],
                        'date_debut_prevue' => $dateDebut->toDateString(),
                        'date_fin_prevue' => $dateFin->toDateString(),
                        'superficie_cultivee' => $superficie * 0.8,
                        'statut' => ($idx % 3 == 0) ? 'en_cours' : ($idx % 3 == 1 ? 'terminee' : 'planifiee'),
                        'date_debut_reelle' => $dateDebut->toDateString(),
                    ]
                );

                // Intrant phytosanitaire avec DAR variable
                $delai = 7 + $idx; // 7, 8 ou 9 jours
                $substances = ['Hydroxyde de cuivre', 'Perméthrine', 'Spinosad'];
                $intrantNom = 'Traitement ' . ($idx + 1) . ' - ' . $substances[array_rand($substances)];

                $intrant = \App\Models\Intrant::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'nom' => $intrantNom],
                    ['unite_id' => $uniteDefautId, 'categorie' => 'phytosanitaire', 'actif' => true, 'is_phytosanitaire' => true, 'substance_active' => $substances[array_rand($substances)], 'delai_avant_recolte_jours' => $delai]
                );

                $stock = \App\Models\Stock::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'intrant_id' => $intrant->id],
                    ['quantite_disponible' => 5 + $idx * 5, 'seuil_alerte' => 2 + $idx]
                );
                if ((float)$stock->quantite_disponible == 0.0) {
                    $stock->update(['quantite_disponible' => 5 + $idx * 5, 'seuil_alerte' => 2 + $idx]);
                }

                // Opérations financières par campagne
                $montantDepense = 20000 + ($idx + 1) * 15000;
                $montantRecette = 80000 + ($idx + 1) * 40000;

                \App\Models\OperationFinanciere::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => 'depense', 'categorie' => 'intrants', 'montant' => $montantDepense, 'date_operation' => $dateDebut->subDays(5)->toDateString()],
                    ['description' => 'Achat pour Campagne ' . ($idx + 1), 'user_id' => $gestionnaire->id]
                );

                \App\Models\OperationFinanciere::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => 'recette', 'categorie' => 'vente', 'montant' => $montantRecette, 'date_operation' => $dateFin->toDateString()],
                    ['description' => 'Vente Campagne ' . ($idx + 1), 'user_id' => $gestionnaire->id]
                );

                // Affectation agent à campagne
                $agentUser = User::where('email', $agentEmail)->first();
                if ($agentUser) {
                    \Illuminate\Support\Facades\DB::table('campagne_user')->updateOrInsert(
                        ['campagne_id' => $campagne->id, 'user_id' => $agentUser->id],
                        [
                            'affecte_par' => $gestionnaire->id,
                            'affecte_le' => now(),
                            'actif' => true,
                            'peut_enregistrer_activites' => true,
                            'peut_enregistrer_traitements' => $idx % 2 == 0,
                            'peut_declarer_recoltes' => true,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }

                // Activité démo par parcelle
                $typesActivite = ['arrosage', 'fertilisation', 'désherbage', 'taille', 'palissage', 'ramassage'];
                $activiteUser = $agentUser ?? $gestionnaire;
                \App\Models\Activite::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => $typesActivite[array_rand($typesActivite)], 'date_activite' => $dateDebut->subDays(3)->toDateString()],
                    [
                        'user_id' => $activiteUser->id,
                        'description' => 'Terrain ' . $p . ' Campagne ' . ($idx + 1),
                        'cout' => 500 + ($idx + 1) * 100,
                    ]
                );

                // Observation démo
                $gravites = ['faible', 'modérée', 'forte'];
                \App\Models\ObservationCampagne::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_observation' => $dateDebut->toDateString(), 'description' => 'Observation Terrain ' . $p],
                    [
                        'user_id' => $agentUser?->id ?? $gestionnaire->id,
                        'gravite' => $gravites[array_rand($gravites)],
                    ]
                );

                // Prévision versionnée
                $existingPrev = \App\Models\PrevisionRecolte::where('campagne_id', $campagne->id)->first();
                if (!$existingPrev) {
                    \App\Models\PrevisionRecolte::create([
                        'exploitation_id' => $exploitation->id,
                        'campagne_id' => $campagne->id,
                        'unite_id' => $uniteDefautId,
                        'user_id' => $gestionnaire->id,
                        'numero_version' => 1,
                        'quantite_prevue' => 100 + ($idx + 1) * 30,
                        'date_recolte_prevue' => $dateFin->toDateString(),
                        'cree_le' => now(),
                    ]);
                }

                // Récolte en attente ou validée
                $statutsRecolte = ['en_attente', 'validee', 'rejetee'];
                $statutRecolte = $statutsRecolte[array_rand($statutsRecolte)];
                $quantiteRecolte = 20 + ($idx + 1) * 5 + array_rand(range(0, 10));
                \App\Models\Recolte::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_recolte' => $dateFin->subDays(1)->toDateString(), 'quantite' => $quantiteRecolte, 'unite_id' => $uniteDefautId],
                    [
                        'user_id' => $agentUser?->id ?? $gestionnaire->id,
                        'statut' => $statutRecolte,
                    ]
                );
            }
        }
    }
}