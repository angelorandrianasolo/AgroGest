# AgroGest — Plan de tests critiques

> Phase 2 — proposition. Aucun test n'est encore écrit.
> Framework : **PHPUnit** (comme dans les TD), `RefreshDatabase`, tests de fonctionnalité HTTP et tests de Service.

---

## 1. Organisation

```
tests/
├── Feature/
│   ├── Auth/
│   │   ├── LoginTest.php
│   │   └── ApiAuthTest.php
│   ├── Exploitation/
│   │   ├── ExploitationCreationTest.php
│   │   └── MemberManagementTest.php
│   ├── Campaign/
│   │   └── CampaignStatusTest.php
│   ├── Stock/
│   │   ├── StockMovementTest.php
│   │   └── StockConcurrencyTest.php
│   ├── Treatment/
│   │   ├── TreatmentRegistrationTest.php
│   │   └── TreatmentPhotoTest.php
│   ├── Harvest/
│   │   ├── HarvestDarTest.php
│   │   └── HarvestWorkflowTest.php
│   ├── Forecast/
│   │   └── ForecastVersionTest.php
│   ├── Finance/
│   │   └── FinanceTest.php
│   ├── Security/
│   │   ├── AuthorizationTest.php
│   │   └── TenantIsolationTest.php
│   └── Api/
│       └── ApiTest.php
├── Unit/
│   ├── DarServiceTest.php
│   └── UnitConversionServiceTest.php
└── Concerns/
    └── CreatesTenant.php
```

### 1.1 Helpers de test

```php
trait CreatesTenant
{
    protected function creerTenant(
        RoleExploitation $role = RoleExploitation::Gestionnaire
    ): array {
        $user = User::factory()->create(['statut' => StatutUtilisateur::Actif]);
        $exploitation = Exploitation::factory()->create(['created_by' => $user->id]);

        ExploitationUser::create([
            'user_id'         => $user->id,
            'exploitation_id' => $exploitation->id,
            'role'            => $role,
            'statut'          => StatutMembre::Actif,
            'date_adhesion'   => now()->toDateString(),
        ]);

        return [$user, $exploitation];
    }
}
```

Les tests qui utilisent les référentiels appellent `$this->seed(ReferentielSeeder::class)` (unités + cultures).

---

## 2. Tests de la règle « une seule campagne `en_cours` par parcelle »

**Classe** : `CampaignStatusTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Deux campagnes `planifiee` sur la même parcelle | autorisé |
| 2 | Démarrer la première | `statut = en_cours`, `date_debut_reelle` renseignée |
| 3 | Démarrer la seconde pendant que la première est `en_cours` | `ValidationException`, seconde reste `planifiee` |
| 4 | Terminer la première | `statut = terminee`, `date_fin_reelle` renseignée |
| 5 | Démarrer la seconde après la fin de la première | autorisé |
| 6 | Forcer en SQL deux `en_cours` sur la même parcelle | `QueryException` code `23000` (index unique) |
| 7 | Démarrer une campagne `terminee` ou `annulee` | refusé |

```php
public function test_une_seule_campagne_en_cours_par_parcelle(): void
{
    [$user, $exploitation] = $this->creerTenant();
    $parcelle = Parcelle::factory()->create(['exploitation_id' => $exploitation->id]);

    $a = Campagne::factory()->create([
        'exploitation_id' => $exploitation->id,
        'parcelle_id'     => $parcelle->id,
        'statut'          => StatutCampagne::Planifiee,
    ]);
    $b = Campagne::factory()->create([
        'exploitation_id' => $exploitation->id,
        'parcelle_id'     => $parcelle->id,
        'statut'          => StatutCampagne::Planifiee,
    ]);

    $this->actingAs($user);
    app(CampaignService::class)->demarrer($a, $user);

    $this->expectException(ValidationException::class);
    app(CampaignService::class)->demarrer($b, $user);

    $this->assertDatabaseHas('campagnes', [
        'id' => $b->id,
        'statut' => 'planifiee',
    ]);
}
```

---

## 3. Tests DAR — module personnel (critique)

**Classe** : `HarvestDarTest` + `DarServiceTest`

### 3.1 Calcul

| # | Scénario | Attendu |
|---|---|---|
| 1 | Traitement le 01/03/2026, DAR 14 | `date_recolte_autorisee = 15/03/2026` |
| 2 | DAR 0 | récolte autorisée le jour même |
| 3 | DAR 1 | récolte autorisée le lendemain |
| 4 | Deux traitements avec DAR différents | la date la plus tardive bloque |
| 5 | Modification du DAR de l'intrant après le traitement | le snapshot du traitement ne change pas |
| 6 | Nouveau traitement après modification de l'intrant | le nouveau snapshot utilise la nouvelle valeur |

### 3.2 Blocage

| # | Scénario | Attendu |
|---|---|---|
| 7 | Récolte la veille de la date autorisée | `ValidationException` avec la date autorisée |
| 8 | Récolte le jour autorisé | autorisée, `statut = en_attente` |
| 9 | Récolte après la date autorisée | autorisée |
| 10 | Déclaration autorisée, puis traitement ajouté avant validation | validation bloquée |
| 11 | Resoumission après rejet avec une date encore bloquée | refusée |
| 12 | Validation d'une récolte dont la date est bloquée | refusée |
| 13 | Intrant non phytosanitaire | refusé |
| 14 | Intrant phytosanitaire sans DAR | refusé |
| 15 | Date de récolte fournie par le client ≠ date calculée | le Service recalcule et ignore la valeur client |

```php
public function test_recolte_bloquee_avant_la_date_autorisee(): void
{
    [$user, $exploitation] = $this->creerTenant();
    $this->seed(ReferentielSeeder::class);

    $parcelle = Parcelle::factory()->create(['exploitation_id' => $exploitation->id]);
    $intrant = Intrant::factory()->create([
        'exploitation_id' => $exploitation->id,
        'is_phytosanitaire' => true,
        'substance_active' => 'Azoxystrobine',
        'delai_avant_recolte_jours' => 14,
    ]);

    $campagne = Campagne::factory()->create([
        'exploitation_id' => $exploitation->id,
        'parcelle_id'     => $parcelle->id,
        'statut'          => StatutCampagne::EnCours,
    ]);

    app(TreatmentService::class)->enregistrer($campagne, [
        'intrant_id' => $intrant->id,
        'quantite_appliquee' => 2,
        'date_traitement' => '2026-03-01',
    ], $user);

    $this->actingAs($user);

    $this->expectException(ValidationException::class);

    app(HarvestService::class)->declarer($campagne, [
        'unite_id' => $intrant->unite_id,
        'quantite' => 100,
        'date_recolte' => '2026-03-14',
    ], $user);
}

public function test_recolte_autorisee_le_jour_de_la_date_autorisee(): void
{
    // ... même préparation, date_recolte = 2026-03-15

    $recolte = app(HarvestService::class)->declarer($campagne, [
        'unite_id' => $intrant->unite_id,
        'quantite' => 100,
        'date_recolte' => '2026-03-15',
    ], $user);

    $this->assertSame(StatutRecolte::EnAttente, $recolte->statut);
    $this->assertDatabaseHas('recoltes', ['id' => $recolte->id, 'statut' => 'en_attente']);
}
```

---

## 4. Tests du cycle de vie des récoltes

**Classe** : `HarvestWorkflowTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Agent avec `peut_declarer_recoltes` déclare | `en_attente` |
| 2 | Agent sans permission déclare | `403` |
| 3 | Agent tente de valider | `403` |
| 4 | Gestionnaire rejette sans motif | `422` / `ValidationException` |
| 5 | Gestionnaire rejette avec motif | `rejetee`, historique `rejet` |
| 6 | Auteur resoumet | `en_attente`, `motif_rejet = null`, historique `resoumission` |
| 7 | Gestionnaire valide | `validee`, `validee_par`, `validee_le` |
| 8 | Production officielle | seules les `validee` sont comptées |
| 9 | Gestionnaire corrige une `validee` | statut reste `validee`, historique `correction`, audit |
| 10 | Gestionnaire annule | `annulee`, historique `annulation` |
| 11 | Suppression | aucune route ; `delete` Policy = false |
| 12 | Auteur modifie une `validee` | `403` |

---

## 5. Tests de stock et de concurrence

**Classe** : `StockMovementTest`, `StockConcurrencyTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Entrée de 10 kg | solde 10, mouvement `entree` |
| 2 | Consommation de 4 kg | solde 6, mouvement `consommation` |
| 3 | Consommation de 7 kg avec solde 6 | `ValidationException`, solde 6, aucun mouvement |
| 4 | Deux consommations successives de 4 kg sur un stock de 5 | la seconde échoue, solde 1 |
| 5 | Écriture directe d'un solde négatif | `QueryException` (CHECK) |
| 6 | Correction d'une erreur | contre-mouvement, historique conservé |
| 7 | Conversion 2 sacs de 50 kg → kg | 100 kg |
| 8 | Conversion kg → L | refusée |
| 9 | Agent tente une entrée | `403` |
| 10 | Consommation par un agent sans permission | `403` |
| 11 | Traitement avec stock insuffisant | rollback complet : ni traitement, ni activité, ni mouvement |

```php
public function test_le_stock_ne_devient_jamais_negatif(): void
{
    [$user, $exploitation] = $this->creerTenant();
    $stock = Stock::factory()->create([
        'exploitation_id' => $exploitation->id,
        'quantite_disponible' => 5,
        'seuil_alerte' => 1,
    ]);

    $service = app(StockService::class);

    $service->enregistrerMouvement($stock, [
        'type_mouvement' => 'consommation',
        'quantite' => 4,
        'unite_id' => $stock->intrant->unite_id,
        'date_mouvement' => now()->toDateString(),
    ], $user);

    $this->assertDatabaseHas('stocks', [
        'id' => $stock->id,
        'quantite_disponible' => 1,
    ]);

    $this->expectException(ValidationException::class);

    $service->enregistrerMouvement($stock->fresh(), [
        'type_mouvement' => 'consommation',
        'quantite' => 2,
        'unite_id' => $stock->intrant->unite_id,
        'date_mouvement' => now()->toDateString(),
    ], $user);

    $this->assertDatabaseHas('stocks', [
        'id' => $stock->id,
        'quantite_disponible' => 1,
    ]);
    $this->assertDatabaseCount('mouvements_stock', 1);
}
```

> Le test « deux transactions réellement simultanées » est difficile à automatiser en PHPUnit. Le test ci-dessus vérifie la règle fonctionnelle ; la concurrence est garantie par `lockForUpdate()` + `CHECK` et expliquée en soutenance. Un test manuel avec deux connexions MySQL peut être ajouté en annexe.

---

## 6. Tests d'isolation SaaS

**Classe** : `TenantIsolationTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Utilisateur A consulte une parcelle de B | `403` |
| 2 | Utilisateur A modifie une campagne de B | `403` |
| 3 | Utilisateur A consulte une récolte de B | `403` |
| 4 | Agent A consulte une campagne non affectée de A | `403` |
| 5 | `exploitation_id` de B dans le corps de la requête | ignoré ; la ressource reste celle de A |
| 6 | Insertion SQL d'une campagne avec parcelle de B et exploitation A | `QueryException` (FK composite) |
| 7 | API avec token A sur une ressource de B | `403` ou `404` |
| 8 | Administrateur plateforme sur une ferme dont il n'est pas membre | `403` |
| 9 | Refus d'accès | ligne `audit_logs` avec `access.denied` |
| 10 | Agent non affecté à une campagne | absente des listes |

```php
public function test_un_utilisateur_ne_peut_pas_voir_la_parcelle_dune_autre_exploitation(): void
{
    [$userA] = $this->creerTenant();
    [$userB, $exploitationB] = $this->creerTenant();

    $parcelleB = Parcelle::factory()->create(['exploitation_id' => $exploitationB->id]);

    $this->actingAs($userA)
        ->get(route('parcelles.show', $parcelleB))
        ->assertForbidden();
}
```

---

## 7. Tests des prévisions versionnées

**Classe** : `ForecastVersionTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Trois créations successives | versions 1, 2, 3 |
| 2 | Anciennes versions | intactes |
| 3 | `dernierePrevision` | version 3 |
| 4 | Insertion directe d'un doublon `(campagne_id, numero_version)` | `QueryException` |
| 5 | Tentative de mise à jour d'une version | aucune route / Policy `false` |
| 6 | Tentative de suppression | aucune route / Policy `false` |
| 7 | Deux créations concurrentes | verrou + index unique ; pas de doublon |

---

## 8. Tests financiers

**Classe** : `FinanceTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Dépense 1 000 + recette 2 500 | marge 1 500 |
| 2 | Consommation de stock | aucune opération financière créée |
| 3 | Achat d'intrant | une dépense, pas de double comptage |
| 4 | Filtre par campagne / période | totaux corrects |
| 5 | Agent | `403` sur toutes les routes financières |
| 6 | Nouvelle opération | cache du résumé invalidé |

---

## 9. Tests d'autorisation

**Classe** : `AuthorizationTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Gestionnaire crée une parcelle | `201` / redirection |
| 2 | Agent crée une parcelle | `403` |
| 3 | Agent ajoute un membre | `403` |
| 4 | Agent crée une prévision | `403` |
| 5 | Agent saisit une dépense | `403` |
| 6 | Gestionnaire désactive le dernier gestionnaire | refusé |
| 7 | Gestionnaire ajoute un utilisateur inconnu | `422` |
| 8 | Administrateur plateforme gère les comptes | autorisé |
| 9 | Administrateur plateforme accède aux données d'une ferme | `403` |
| 10 | Agent avec `peut_enregistrer_traitements` | autorisé |
| 11 | Agent sans permission | `403` |
| 12 | Bouton masqué mais requête directe | `403` côté serveur |

---

## 10. Tests API

**Classe** : `ApiTest` + `ApiAuthTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | `POST /api/login` sans token | `200` + token |
| 2 | Mauvais mot de passe | `422` ou `401` |
| 3 | Utilisateur inactif | `403` |
| 4 | `GET /api/campagnes` sans token | `401` |
| 5 | `GET /api/campagnes` avec token | `200`, structure JSON |
| 6 | `POST /api/campagnes/{id}/traitements` valide | `201` |
| 7 | Traitement avec DAR bloquant | `422`, message explicite |
| 8 | Agent sans permission | `403` |
| 9 | `POST /api/recoltes/{id}/validate` par un agent | `403` |
| 10 | Ressource inconnue | `404` |
| 11 | Token révoqué | `401` |
| 12 | `GET /api/campagnes/{id}/dar` | date autorisée + jours restants |

```php
public function test_api_traitement_retourne_422_si_dar_bloquant(): void
{
    [$user, $exploitation] = $this->creerTenant();
    $campagne = Campagne::factory()->create(['exploitation_id' => $exploitation->id]);
    // ... traitement avec DAR

    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/campagnes/{$campagne->id}/recoltes", [
            'quantite' => 100,
            'unite_id' => 1,
            'date_recolte' => '2026-03-14',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('date_recolte');
}
```

---

## 11. Tests de traçabilité

**Classe** : `TraceabilityTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Validation d'une récolte | `historique_recoltes` + `audit_logs` |
| 2 | Contenu de l'historique | action, avant/après, auteur, motif, date |
| 3 | Contenu de l'audit | action technique, entité, IP, pas de secret |
| 4 | Correction d'une récolte validée | avant/après conservés, statut `validee` |
| 5 | Rejet puis resoumission | deux lignes d'historique |
| 6 | Prévisions | anciennes versions toujours présentes |
| 7 | Refus d'accès | ligne `access.denied` |
| 8 | Suppression d'un historique | impossible (pas de route) |

---

## 12. Tests du module personnel (photo et DAR)

**Classe** : `TreatmentPhotoTest`, `TreatmentRegistrationTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Créer un intrant sans photo | autorisé |
| 2 | Créer un intrant avec photo valide | fichier privé, chemin en base |
| 3 | Upload d'un fichier non image | `422` |
| 4 | Upload > 2 Mo | `422` |
| 5 | Créer un traitement sans photo | autorisé (photo facultative) |
| 6 | Traitement avec DAR 0 | date autorisée = date du traitement |
| 7 | Traitement avec DAR 14 | snapshot et date corrects |
| 8 | Modification de l'intrant après traitement | snapshot inchangé |
| 9 | Traitement non phytosanitaire | refusé |
| 10 | Traitement sans DAR | refusé |
| 11 | Traitement avec consommation de stock | mouvement lié, transaction |
| 12 | Stock insuffisant | rollback total |

---

## 13. Tests de recherche, filtres, tri et pagination

**Classe** : `ActivityFilterTest`

| # | Scénario | Attendu |
|---|---|---|
| 1 | Filtre par campagne | résultats filtrés |
| 2 | Filtre par parcelle | résultats filtrés |
| 3 | Filtre par type | résultats filtrés |
| 4 | Filtre par période | résultats filtrés |
| 5 | Tri sur colonne autorisée | ordre correct |
| 6 | Tri sur colonne arbitraire | `422` (liste blanche) |
| 7 | Pagination | 15 par page, total correct |
| 8 | Agent | uniquement ses campagnes affectées |
| 9 | État vide | réponse vide propre |

---

## 14. Couverture par critère du barème

| Critère (barème) | Tests |
|---|---|
| Analyse et modélisation | `DarServiceTest`, `CampaignStatusTest`, `TenantIsolationTest` |
| Base de données et relations Eloquent | `CampaignStatusTest`, `ForecastVersionTest`, `TenantIsolationTest` |
| Fonctionnalités métier | `HarvestWorkflowTest`, `StockMovementTest`, `TreatmentRegistrationTest` |
| Architecture et qualité | tests de Service + `ApiTest` |
| Authentification, autorisation, isolation | `AuthorizationTest`, `TenantIsolationTest`, `ApiAuthTest` |
| Transactions, intégrité, concurrence | `StockConcurrencyTest`, `CampaignStatusTest`, `ForecastVersionTest` |
| API, Events, Jobs, Notifications, Cache | `ApiTest`, `EventTest`, `JobTest`, `CacheTest` |
| Tests et sécurité | l'ensemble + `TreatmentPhotoTest` |
| Module personnel et originalité | `HarvestDarTest`, `DarServiceTest`, `TreatmentPhotoTest` |
| Rapport, Git, documentation | commits réguliers + README |

---

## 15. Commandes

```bash
# Tous les tests
php artisan test

# Tests critiques DAR
php artisan test --filter=HarvestDarTest

# Isolation SaaS
php artisan test --filter=TenantIsolationTest

# Concurrence stock
php artisan test --filter=StockConcurrencyTest

# Avec couverture (si Xdebug/PCOV disponible)
php artisan test --coverage
```

---

## 16. Ce que les tests doivent prouver en soutenance

1. Le DAR **bloque** réellement une récolte avant la date autorisée, et **autorise** le jour même.
2. Le snapshot **protège** le traitement contre une modification ultérieure de l'intrant.
3. Une parcelle ne peut pas avoir **deux campagnes `en_cours`**.
4. Le stock ne devient **jamais négatif**, même en cas de consommation concurrente.
5. Un utilisateur de la ferme A ne peut **jamais** lire ou modifier les données de la ferme B, même en connaissant l'ID.
6. Un agent **ne peut pas** valider sa propre récolte ni accéder aux finances.
7. Les corrections de récolte sont **tracées** avec avant/après, et les versions de prévision sont **conservées**.
8. L'API renvoie les **bons codes** : `401`, `403`, `404`, `422`, `201`.
