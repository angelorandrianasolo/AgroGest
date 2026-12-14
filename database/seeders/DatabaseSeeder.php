<?php

namespace Database\Seeders;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use App\Models\Activite;
use App\Models\Assolement;
use App\Models\Campagne;
use App\Models\Client;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\Fertilisation;
use App\Models\Fournisseur;
use App\Models\HistoriqueRecolte;
use App\Models\Intrant;
use App\Models\Irrigation;
use App\Models\LotRecolte;
use App\Models\MouvementStock;
use App\Models\ObservationCampagne;
use App\Models\OperationFinanciere;
use App\Models\Parcelle;
use App\Models\PrevisionRecolte;
use App\Models\Recolte;
use App\Models\Stock;
use App\Models\SurveillanceSanitaire;
use App\Models\TacheCulturale;
use App\Models\Traitement;
use App\Models\UniteMesure;
use App\Models\UsageMateriel;
use App\Models\User;
use App\Models\Variete;
use App\Models\Vente;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@agrogest.test'],
            ['nom' => 'Amina Rakoto', 'password' => Hash::make('password'), 'is_platform_admin' => true, 'statut' => 'actif', 'telephone' => '+261 34 00 000 01', 'adresse' => 'Antananarivo']
        );

        $gestionnaire = User::updateOrCreate(
            ['email' => 'gestionnaire@agrogest.test'],
            ['nom' => 'Solo Randria', 'password' => Hash::make('password'), 'is_platform_admin' => false, 'statut' => 'actif', 'telephone' => '+261 34 00 000 02', 'adresse' => 'Itasy']
        );

        $gestionnaire2 = User::updateOrCreate(
            ['email' => 'gestionnaire2@agrogest.test'],
            ['nom' => 'Miora Andry', 'password' => Hash::make('password'), 'is_platform_admin' => false, 'statut' => 'actif', 'telephone' => '+261 34 00 000 03', 'adresse' => 'Vakinankaratra']
        );

        $agent1 = User::updateOrCreate(
            ['email' => 'agent1@agrogest.test'],
            ['nom' => 'Tiana Agent', 'password' => Hash::make('password'), 'is_platform_admin' => false, 'statut' => 'actif', 'telephone' => '+261 34 00 000 11', 'adresse' => 'Itasy']
        );
        $agent2 = User::updateOrCreate(
            ['email' => 'agent2@agrogest.test'],
            ['nom' => 'Faly Agent', 'password' => Hash::make('password'), 'is_platform_admin' => false, 'statut' => 'actif', 'telephone' => '+261 34 00 000 12', 'adresse' => 'Analamanga']
        );
        $agent3 = User::updateOrCreate(
            ['email' => 'agent3@agrogest.test'],
            ['nom' => 'Lova Agent', 'password' => Hash::make('password'), 'is_platform_admin' => false, 'statut' => 'actif', 'telephone' => '+261 34 00 000 13', 'adresse' => 'Vakinankaratra']
        );

        $agents = [$agent1, $agent2, $agent3];

        $exploitationDefs = [
            ['nom' => 'Domaine des Rizières Vertes', 'legacy' => 'Ferme1', 'localisation' => 'Ampefy, Itasy', 'type' => 'maraichage', 'superficie' => 3.50, 'responsable' => $gestionnaire],
            ['nom' => 'Jardin de Soavina', 'legacy' => 'Ferme2', 'localisation' => 'Sabotsy Namehana, Analamanga', 'type' => 'fruitier', 'superficie' => 5.20, 'responsable' => $gestionnaire2],
            ['nom' => 'Pépinière d’Antsirabe', 'legacy' => 'Ferme3', 'localisation' => 'Antsirabe, Vakinankaratra', 'type' => 'biologique', 'superficie' => 2.80, 'responsable' => $gestionnaire],
        ];

        $exploitations = [];
        foreach ($exploitationDefs as $idx => $def) {
            $exploitation = Exploitation::where('created_by', $gestionnaire->id)
                ->whereIn('nom', [$def['nom'], $def['legacy']])
                ->first();

            if (! $exploitation) {
                $exploitation = Exploitation::create([
                    'nom' => $def['nom'],
                    'created_by' => $gestionnaire->id,
                    'responsable_user_id' => $def['responsable']->id,
                    'localisation' => $def['localisation'],
                    'type' => $def['type'],
                    'superficie' => $def['superficie'],
                    'statut' => 'actif',
                ]);
            } else {
                $exploitation->update([
                    'nom' => $def['nom'],
                    'localisation' => $def['localisation'],
                    'type' => $def['type'],
                    'superficie' => $def['superficie'],
                    'responsable_user_id' => $exploitation->responsable_user_id ?: $def['responsable']->id,
                ]);
            }
            $exploitations[$idx] = $exploitation;
        }

        // Membres
        foreach ($exploitations as $idx => $exploitation) {
            $manager = $exploitationDefs[$idx]['responsable'];
            foreach ([$gestionnaire, $gestionnaire2] as $g) {
                ExploitationUser::firstOrCreate(
                    ['user_id' => $g->id, 'exploitation_id' => $exploitation->id],
                    ['role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->subDays(90)->toDateString()]
                );
            }
            // s'assurer que le responsable principal est bien gestionnaire actif
            ExploitationUser::updateOrCreate(
                ['user_id' => $manager->id, 'exploitation_id' => $exploitation->id],
                ['role' => RoleExploitation::Gestionnaire->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->subDays(90)->toDateString()]
            );

            // deux agents par exploitation
            $assignedAgents = [$agents[$idx], $agents[($idx + 1) % 3]];
            foreach ($assignedAgents as $aIndex => $agent) {
                ExploitationUser::firstOrCreate(
                    ['user_id' => $agent->id, 'exploitation_id' => $exploitation->id],
                    ['role' => RoleExploitation::Agent->value, 'statut' => StatutMembre::Actif->value, 'date_adhesion' => now()->subDays(30 - $aIndex * 5)->toDateString()]
                );
            }
        }

        $uniteDefs = [
            ['nom' => 'Kilogramme', 'symbole' => 'kg', 'categorie' => 'masse', 'facteur_conversion' => 1],
            ['nom' => 'Gramme', 'symbole' => 'g', 'categorie' => 'masse', 'facteur_conversion' => 0.001],
            ['nom' => 'Litre', 'symbole' => 'L', 'categorie' => 'volume', 'facteur_conversion' => 1],
            ['nom' => 'Millilitre', 'symbole' => 'mL', 'categorie' => 'volume', 'facteur_conversion' => 0.001],
            ['nom' => 'Pièce', 'symbole' => 'pc', 'categorie' => 'nombre', 'facteur_conversion' => 1],
        ];
        foreach ($uniteDefs as $u) {
            UniteMesure::firstOrCreate(['symbole' => $u['symbole']], ['nom' => $u['nom'], 'categorie' => $u['categorie'], 'facteur_conversion' => $u['facteur_conversion']]);
        }
        $kg = UniteMesure::where('symbole', 'kg')->firstOrFail();
        $l = UniteMesure::where('symbole', 'L')->firstOrFail();
        $pc = UniteMesure::where('symbole', 'pc')->firstOrFail();

        $cultureDefs = [
            ['nom' => 'Tomate Roma', 'actif' => true],
            ['nom' => 'Laitue Brune', 'actif' => true],
            ['nom' => 'Carotte Nantaise', 'actif' => true],
            ['nom' => 'Chou Kale', 'actif' => true],
            ['nom' => 'Poivron', 'actif' => true],
            ['nom' => 'Aubergine', 'actif' => true],
            ['nom' => 'Betterave', 'actif' => true],
            ['nom' => 'Oignon', 'actif' => true],
        ];
        $cultures = [];
        foreach ($cultureDefs as $cd) {
            $cultures[] = Culture::firstOrCreate(['nom' => $cd['nom']], ['actif' => $cd['actif']]);
        }

        $stockService = app(StockService::class);

        foreach ($exploitations as $idx => $exploitation) {
            $manager = $exploitationDefs[$idx]['responsable'];
            $agentA = $agents[$idx];
            $agentB = $agents[($idx + 1) % 3];

            $client = Client::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'nom' => ['Marché d’Ampefy', 'Restaurant La Table Verte', 'Grossiste Tsena Soa'][$idx]],
                ['type' => ['marche', 'restaurant', 'grossiste'][$idx], 'telephone' => '+261 33 10 00 0'.$idx, 'email' => 'client'.$idx.'@demo.test', 'adresse' => $exploitation->localisation, 'actif' => true]
            );
            $fournisseur = Fournisseur::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'nom' => ['AgriFournitures Itasy', 'Semences & Co', 'Bio Intrants Mada'][$idx]],
                ['type' => 'intrants', 'telephone' => '+261 32 20 00 0'.$idx, 'email' => 'fournisseur'.$idx.'@demo.test', 'adresse' => 'Antananarivo', 'actif' => true]
            );

            $variete = Variete::firstOrCreate(
                ['culture_id' => $cultures[$idx]->id, 'exploitation_id' => $exploitation->id, 'nom' => ['Roma VF', 'Brune d’Hiver', 'Nantaise améliorée'][$idx]],
                ['cycle_jours' => [90, 60, 75][$idx], 'description' => 'Variété de démonstration', 'actif' => true]
            );

            $parcelleDefs = [
                ['code' => 'P1', 'nom' => ['Nord Tomates', 'Bloc Laitues', 'Plateau Carottes'][$idx], 'superficie' => 0.8 + $idx * 0.3, 'localisation' => 'Bloc A', 'statut' => 'active'],
                ['code' => 'P2', 'nom' => ['Sud Brassicacées', 'Pépinière Ombrière', 'Bas-fond Oignons'][$idx], 'superficie' => 0.6 + $idx * 0.2, 'localisation' => 'Bloc B', 'statut' => $idx === 1 ? 'active' : 'en_repos'],
            ];

            foreach ($parcelleDefs as $pIndex => $pDef) {
                $parcelle = Parcelle::updateOrCreate(
                    ['exploitation_id' => $exploitation->id, 'code' => $pDef['code']],
                    ['nom' => $pDef['nom'], 'superficie' => $pDef['superficie'], 'localisation' => $pDef['localisation'], 'statut' => $pDef['statut']]
                );

                $culture = $cultures[($idx + $pIndex) % count($cultures)];
                $campagneName = 'Campagne '.($idx + 1).'-'.$pDef['code'].' '.now()->year;
                $campagne = Campagne::where('exploitation_id', $exploitation->id)->where('nom', $campagneName)->first();
                if (! $campagne) {
                    // reuse legacy name if present for P1
                    $legacyName = 'Campagne '.($idx + 1).' Saison '.($idx + 1);
                    $campagne = $pIndex === 0 ? Campagne::where('exploitation_id', $exploitation->id)->where('nom', $legacyName)->first() : null;
                }
                $dateDebut = now()->subDays(40 - $idx * 5 - $pIndex * 7);
                $dateFin = (clone $dateDebut)->addDays(75);
                $statutCampagne = $pIndex === 0 ? 'en_cours' : ($idx === 1 ? 'planifiee' : 'terminee');
                $payloadCampagne = [
                    'parcelle_id' => $parcelle->id,
                    'culture_id' => $culture->id,
                    'variete_id' => $pIndex === 0 ? $variete->id : null,
                    'nom' => $campagneName,
                    'variete' => $pIndex === 0 ? $variete->nom : null,
                    'date_debut_prevue' => $dateDebut->toDateString(),
                    'date_fin_prevue' => $dateFin->toDateString(),
                    'superficie_cultivee' => round($parcelle->superficie * 0.85, 2),
                    'statut' => $statutCampagne,
                    'date_debut_reelle' => $statutCampagne !== 'planifiee' ? $dateDebut->toDateString() : null,
                    'date_fin_reelle' => $statutCampagne === 'terminee' ? $dateFin->toDateString() : null,
                ];
                if ($campagne) {
                    $campagne->update($payloadCampagne);
                } else {
                    $campagne = Campagne::create(array_merge(['exploitation_id' => $exploitation->id], $payloadCampagne));
                }

                foreach ([$agentA, $agentB] as $agent) {
                    DB::table('campagne_user')->updateOrInsert(
                        ['campagne_id' => $campagne->id, 'user_id' => $agent->id],
                        [
                            'affecte_par' => $manager->id,
                            'affecte_le' => now()->subDays(20),
                            'actif' => true,
                            'peut_enregistrer_activites' => true,
                            'peut_enregistrer_traitements' => $agent->id === $agentA->id,
                            'peut_declarer_recoltes' => true,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }

                // Intrant / stock
                $intrant = Intrant::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'nom' => ['Bouillie bordelaise', 'Savon noir', 'Neem bio'][$idx]],
                    ['unite_id' => $l->id, 'categorie' => 'phytosanitaire', 'actif' => true, 'is_phytosanitaire' => true, 'substance_active' => ['Sulfate de cuivre', 'Potassium salts', 'Azadirachtine'][$idx], 'delai_avant_recolte_jours' => 7 + $idx]
                );
                $stock = Stock::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'intrant_id' => $intrant->id],
                    ['quantite_disponible' => 0, 'seuil_alerte' => 2]
                );
                if ((float) $stock->quantite_disponible <= 0 && ! MouvementStock::where('stock_id', $stock->id)->exists()) {
                    $stockService->enregistrerMouvement([
                        'stock_id' => $stock->id,
                        'unite_id' => $l->id,
                        'type_mouvement' => 'stock_initial',
                        'quantite' => 20,
                        'date_mouvement' => now()->subDays(30),
                        'motif' => 'Stock initial démo',
                    ], $manager, $exploitation);
                }
                $mvtConso = MouvementStock::where('stock_id', $stock->id)->where('type_mouvement', 'consommation')->where('campagne_id', $campagne->id)->first();
                if (! $mvtConso) {
                    $mvtConso = $stockService->enregistrerMouvement([
                        'stock_id' => $stock->id,
                        'campagne_id' => $campagne->id,
                        'unite_id' => $l->id,
                        'type_mouvement' => 'consommation',
                        'quantite' => 1.5,
                        'date_mouvement' => now()->subDays(10),
                        'motif' => 'Application démo sur '.$campagne->nom,
                    ], $agentA, $exploitation);
                }

                $activite = Activite::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => 'desherbage', 'date_activite' => now()->subDays(12)->toDateString()],
                    ['user_id' => $agentA->id, 'description' => 'Désherbage manuel et paillage.', 'cout' => 15000]
                );

                $traitementDate = now()->subDays(10)->toDateString();
                $traitement = Traitement::where('exploitation_id', $exploitation->id)
                    ->where('campagne_id', $campagne->id)
                    ->whereDate('date_traitement', $traitementDate)
                    ->where('intrant_id', $intrant->id)
                    ->first();
                if (! $traitement) {
                    $traitement = Traitement::create([
                        'exploitation_id' => $exploitation->id,
                        'campagne_id' => $campagne->id,
                        'activite_id' => $activite->id,
                        'intrant_id' => $intrant->id,
                        'user_id' => $agentA->id,
                        'produit_snapshot' => $intrant->nom,
                        'substance_active_snapshot' => $intrant->substance_active,
                        'quantite_appliquee' => 1.5,
                        'unite_id' => $l->id,
                        'date_traitement' => $traitementDate,
                        'dar_jours_snapshot' => $intrant->delai_avant_recolte_jours,
                        'date_recolte_autorisee' => now()->subDays(10)->addDays((int) $intrant->delai_avant_recolte_jours)->toDateString(),
                        'mouvement_stock_id' => $mvtConso->id,
                    ]);
                }

                ObservationCampagne::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_observation' => now()->subDays(8)->toDateString(), 'description' => 'Présence légère de pucerons sur bordure.'],
                    ['user_id' => $agentB->id, 'gravite' => 'faible']
                );

                $prevision = PrevisionRecolte::where('campagne_id', $campagne->id)->orderByDesc('numero_version')->first();
                if (! $prevision) {
                    PrevisionRecolte::create([
                        'exploitation_id' => $exploitation->id,
                        'campagne_id' => $campagne->id,
                        'unite_id' => $kg->id,
                        'user_id' => $manager->id,
                        'numero_version' => 1,
                        'quantite_prevue' => 120 + $idx * 30 + $pIndex * 10,
                        'date_recolte_prevue' => $dateFin->toDateString(),
                        'cree_le' => now()->subDays(25),
                    ]);
                }

                $recolteDate = now()->subDays(2 + $pIndex)->toDateString();
                $recolte = Recolte::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_recolte' => $recolteDate, 'quantite' => 45 + $idx * 10 + $pIndex * 5, 'unite_id' => $kg->id],
                    ['user_id' => $agentB->id, 'statut' => $pIndex === 0 ? 'validee' : 'en_attente', 'validee_par' => $pIndex === 0 ? $manager->id : null, 'validee_le' => $pIndex === 0 ? now()->subDays(1) : null]
                );
                HistoriqueRecolte::firstOrCreate(
                    ['recolte_id' => $recolte->id, 'action' => 'creation'],
                    ['exploitation_id' => $exploitation->id, 'user_id' => $recolte->user_id, 'anciennes_valeurs' => null, 'nouvelles_valeurs' => ['quantite' => $recolte->quantite, 'statut' => $recolte->statut], 'motif' => 'Déclaration de récolte (démo)', 'date_action' => now()->subDays(2)]
                );
                if ($recolte->statut === 'validee') {
                    HistoriqueRecolte::firstOrCreate(
                        ['recolte_id' => $recolte->id, 'action' => 'validation'],
                        ['exploitation_id' => $exploitation->id, 'user_id' => $manager->id, 'anciennes_valeurs' => ['statut' => 'en_attente'], 'nouvelles_valeurs' => ['statut' => 'validee'], 'motif' => 'Validation gestionnaire (démo)', 'date_action' => now()->subDays(1)]
                    );
                }

                OperationFinanciere::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => 'depense', 'categorie' => 'intrants', 'montant' => 35000 + $idx * 5000, 'date_operation' => now()->subDays(15)->toDateString()],
                    ['description' => 'Achat intrants '.$intrant->nom, 'user_id' => $manager->id]
                );
                OperationFinanciere::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'type' => 'recette', 'categorie' => 'vente', 'montant' => 120000 + $idx * 15000, 'date_operation' => now()->subDays(1)->toDateString()],
                    ['description' => 'Vente récolte '.$culture->nom, 'user_id' => $manager->id]
                );

                TacheCulturale::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'titre' => 'Arrosage '.$pDef['nom']],
                    ['parcelle_id' => $parcelle->id, 'responsable_id' => $agentA->id, 'cree_par' => $manager->id, 'type' => 'irrigation', 'date_prevue' => now()->addDays(2 + $pIndex)->toDateString(), 'statut' => 'planifiee', 'priorite' => $pIndex === 0 ? 'haute' : 'moyenne', 'rappel_le' => now()->addDays(1)->toDateString(), 'notes' => 'Vérifier la pression du goutte-à-goutte.']
                );

                SurveillanceSanitaire::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_observation' => now()->subDays(6)->toDateString(), 'organisme_nuisible' => 'Puceron vert'],
                    ['parcelle_id' => $parcelle->id, 'user_id' => $agentB->id, 'type_probleme' => 'ravageur', 'niveau_gravite' => 'faible', 'seuil_depasse' => false, 'stade_culture' => 'croissance', 'symptomes' => 'Feuilles légèrement enroulées', 'protocole_recommande' => 'Savon noir dilué', 'action_menee' => 'Observation et piégeage', 'statut' => 'sous_surveillance']
                );

                Irrigation::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_irrigation' => now()->subDays(4)->toDateString(), 'parcelle_id' => $parcelle->id],
                    ['user_id' => $agentA->id, 'unite_id' => $l->id, 'volume_eau' => 250 + $idx * 50, 'duree_minutes' => 45, 'source_eau' => 'Forage', 'materiel' => 'Goutte-à-goutte', 'cout' => 3000, 'remarque' => 'Irrigation matinale']
                );

                Fertilisation::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_fertilisation' => now()->subDays(9)->toDateString(), 'parcelle_id' => $parcelle->id],
                    ['intrant_id' => $intrant->id, 'user_id' => $agentA->id, 'unite_id' => $kg->id, 'type_fertilisation' => 'sol', 'produit' => 'Compost maturé', 'dose' => 20, 'methode' => 'Épandage localisé', 'cout' => 8000, 'remarque' => 'Avant buttage']
                );

                UsageMateriel::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'campagne_id' => $campagne->id, 'date_utilisation' => now()->subDays(7)->toDateString(), 'materiel_nom' => 'Motoculteur'],
                    ['activite_id' => $activite->id, 'user_id' => $agentA->id, 'duree_heures' => 2.5, 'carburant_quantite' => 4, 'carburant_unite_id' => $l->id, 'cout' => 12000, 'remarque' => 'Préparation planche']
                );

                $lot = LotRecolte::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'code_lot' => 'LOT-'.$exploitation->id.'-'.$campagne->id.'-'.$pIndex],
                    ['recolte_id' => $recolte->id, 'campagne_id' => $campagne->id, 'date_conditionnement' => now()->subDays(1)->toDateString(), 'quantite' => max(10, (float) $recolte->quantite - 5), 'unite_id' => $kg->id, 'calibre' => 'Moyen', 'qualite' => 'A', 'quantite_ecartee' => 1.5, 'motif_ecart' => 'Calibrage', 'statut' => 'stocke', 'notes' => 'Lot prêt à la vente']
                );

                Vente::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'numero_document' => 'VTE-DEMO-'.$exploitation->id.'-'.$pIndex],
                    ['campagne_id' => $campagne->id, 'recolte_id' => $recolte->id, 'lot_recolte_id' => $lot->id, 'client_id' => $client->id, 'user_id' => $manager->id, 'type_document' => 'facture', 'date_vente' => now()->subDays(1)->toDateString(), 'produit' => $culture->nom, 'quantite' => 10, 'unite_id' => $kg->id, 'prix_unitaire' => 2500, 'montant_total' => 25000, 'statut' => 'payee', 'mode_paiement' => 'mobile_money', 'notes' => 'Vente de démonstration']
                );

                $prevCulture = $cultures[($idx + $pIndex + 2) % count($cultures)];
                Assolement::firstOrCreate(
                    ['exploitation_id' => $exploitation->id, 'parcelle_id' => $parcelle->id, 'annee' => (int) now()->year, 'culture_suivante_id' => $culture->id],
                    ['culture_precedente_id' => $prevCulture->id, 'statut' => $statutCampagne === 'terminee' ? 'realise' : 'planifie', 'notes' => 'Rotation planifiée pour limiter la pression parasitaire.']
                );
            }

            // Thème complémentaire relié : élevage (même exploitation, traçabilité/audit)
            $troupeau = \App\Models\Troupeau::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'nom' => ['Lot poules pondeuses', 'Lot chèvres laitières', 'Lot bovins engraissement'][$idx]],
                ['espece' => ['volaille','caprin','bovin'][$idx], 'race' => ['Locale améliorée','Saanen','Zébu'][$idx], 'effectif' => [60, 12, 8][$idx], 'date_entree' => now()->subDays(45)->toDateString(), 'statut' => 'actif', 'notes' => 'Lot de démonstration']
            );
            \App\Models\SoinAnimal::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'troupeau_id' => $troupeau->id, 'date_soin' => now()->subDays(7)->toDateString(), 'type_soin' => 'vaccination'],
                ['user_id' => $manager->id, 'produit' => 'Vaccin polyvalent', 'veterinaire' => 'Dr Rabe', 'cout' => 25000, 'delai_retrait_jours' => 0, 'date_fin_retrait' => null, 'notes' => 'Vaccination annuelle']
            );
            \App\Models\AlimentationAnimal::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'troupeau_id' => $troupeau->id, 'date_alimentation' => now()->subDays(1)->toDateString(), 'quantite' => 10 + $idx * 5],
                ['user_id' => $agentA->id, 'unite_id' => $kg->id, 'cout' => 8000, 'notes' => 'Ration journalière']
            );
            \App\Models\ProductionAnimale::firstOrCreate(
                ['exploitation_id' => $exploitation->id, 'troupeau_id' => $troupeau->id, 'date_production' => now()->subDays(1)->toDateString(), 'type_produit' => ['oeufs','lait','viande'][$idx]],
                ['user_id' => $agentA->id, 'unite_id' => $idx === 0 ? $pc->id : $kg->id, 'quantite' => [30, 15, 50][$idx], 'prix_unitaire' => [500, 1500, 12000][$idx], 'montant_total' => [15000, 22500, 600000][$idx], 'notes' => 'Production de démonstration']
            );
        }
    }
}
