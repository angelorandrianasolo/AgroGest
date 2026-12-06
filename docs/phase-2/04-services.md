# AgroGest — Services, transactions, concurrence, events et cache

> Phase 2 — proposition. Aucun Service n'est encore créé.
> Les contrôleurs restent minces : validation (Form Request) → autorisation (Policy) → Service → Resource / redirection.

---

## 1. Cartographie des Services

| Service | Responsabilité | Transaction | Événement après commit |
|---|---|---|---|
| `ExploitationService` | créer une exploitation + premier gestionnaire ; gérer les membres | oui | — |
| `CampaignService` | créer, démarrer, terminer, annuler une campagne ; affecter un agent | oui | — |
| `CampagneAccessService` | vérifier l'accès à une campagne et les permissions | non | — |
| `UnitConversionService` | convertir une quantité dans la même catégorie | non | — |
| `StockService` | créer le stock, enregistrer un mouvement, verrouiller le solde | oui | `StockUpdated`, `StockCritical` |
| `TreatmentService` | enregistrer un traitement + snapshot DAR + activité + consommation | oui | — |
| `DarService` | calculer la date autorisée et bloquer une récolte | non | — |
| `HarvestService` | déclarer, modifier, resoumettre, valider, rejeter, corriger, annuler | oui | `HarvestRecorded`, `HarvestValidated` |
| `ForecastService` | créer une version de prévision | oui | — |
| `FinanceService` | enregistrer une dépense/recette ; calculer la marge | oui | — |
| `DashboardService` | indicateurs et cache | non | — |
| `AuditService` | journaliser les opérations sensibles et les 403 | non | — |
| `ReportGenerator` (interface) | générer un rapport de campagne | non | — |

---

## 2. `ExploitationService`

```php
public function creer(array $donnees, User $createur): Exploitation
{
    return DB::transaction(function () use ($donnees, $createur) {
        $exploitation = Exploitation::create([
            ...$donnees,
            'statut'     => StatutExploitation::Actif,
            'created_by' => $createur->id,
        ]);

        ExploitationUser::create([
            'user_id'          => $createur->id,
            'exploitation_id'  => $exploitation->id,
            'role'             => RoleExploitation::Gestionnaire,
            'statut'           => StatutMembre::Actif,
            'date_adhesion'    => now()->toDateString(),
        ]);

        return $exploitation;
    });
}
```

### Gestion des membres

- `ajouterMembre(Exploitation $exploitation, User $utilisateur, RoleExploitation $role, User $acteur)` :
  - l'utilisateur doit être **déjà inscrit** ;
  - pas de doublon `(user_id, exploitation_id)` ;
  - audit.
- `changerRole(...)`, `desactiver(...)` :
  - refuser si cela supprime le **dernier gestionnaire actif** ;
  - audit ;
  - les affectations de campagne de l'agent restent en base mais `actif = false` si le membre est désactivé.
- Aucune création de compte par un gestionnaire.

---

## 3. `CampaignService`

### 3.1 Création

```php
public function creer(Exploitation $exploitation, array $donnees, User $acteur): Campagne
{
    $parcelle = Parcelle::whereKey($donnees['parcelle_id'])->firstOrFail();
    $culture  = Culture::whereKey($donnees['culture_id'])
        ->where('actif', true)->firstOrFail();

    // La parcelle doit appartenir à l'exploitation (défense supplémentaire).
    abort_unless($parcelle->exploitation_id === $exploitation->id, 403);

    // Surface cumulée des campagnes en cours + nouvelle <= surface de la parcelle.
    $this->assertSurfaceDisponible($parcelle, $donnees['superficie_cultivee'], $donnees['date_debut_prevue'], $donnees['date_fin_prevue']);

    return Campagne::create([
        ...$donnees,
        'exploitation_id' => $exploitation->id,
        'statut'          => StatutCampagne::Planifiee,
        'date_debut_reelle' => null,
        'date_fin_reelle'   => null,
    ]);
}
```

### 3.2 Démarrage — règle « une seule campagne `en_cours` par parcelle »

```php
public function demarrer(Campagne $campagne, User $acteur): Campagne
{
    return DB::transaction(function () use ($campagne, $acteur) {
        // 1. Verrouiller la parcelle : sérialise les démarrages concurrents.
        $parcelle = Parcelle::whereKey($campagne->parcelle_id)
            ->lockForUpdate()
            ->firstOrFail();

        // 2. Relire la campagne sous verrou.
        $campagne->refresh();

        if ($campagne->statut !== StatutCampagne::Planifiee) {
            throw ValidationException::withMessages([
                'statut' => 'Seule une campagne planifiée peut être démarrée.',
            ]);
        }

        // 3. Vérifier qu'aucune autre campagne n'est en cours sur la parcelle.
        $dejaEnCours = Campagne::where('parcelle_id', $parcelle->id)
            ->where('statut', StatutCampagne::EnCours)
            ->whereKeyNot($campagne->id)
            ->exists();

        if ($dejaEnCours) {
            throw ValidationException::withMessages([
                'statut' => 'Une campagne est déjà en cours sur cette parcelle.',
            ]);
        }

        // 4. Mise à jour. L'index UNIQUE(parcelle_active_id) est le garde-fou SQL.
        try {
            $campagne->update([
                'date_debut_reelle' => now()->toDateString(),
                'statut'            => StatutCampagne::EnCours,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'statut' => 'Une campagne est déjà en cours sur cette parcelle.',
                ]);
            }
            throw $e;
        }

        return $campagne->refresh();
    });
}
```

**Pourquoi deux protections ?**

1. `lockForUpdate()` sur la parcelle sérialise les deux transactions concurrentes : la seconde attend, puis voit la première campagne `en_cours` et refuse proprement.
2. `UNIQUE(parcelle_active_id)` est la garantie **absolue** au niveau SQL, même si un autre code oublie le verrou.

### 3.3 Fin et annulation

- `terminer(Campagne $campagne)` : uniquement `en_cours` ; `date_fin_reelle = today`, `statut = terminee`.
- `annuler(Campagne $campagne, string $motif)` : `planifiee` ou `en_cours` ; `statut = annulee`, `date_fin_reelle` si nécessaire ; audit.
- Une campagne `terminee` ou `annulee` n'est plus modifiable (sauf correction administrative tracée).

### 3.4 Affectation d'un agent

```php
public function affecterAgent(
    Campagne $campagne,
    User $agent,
    array $permissions,
    User $acteur
): CampagneUser {
    return DB::transaction(function () use ($campagne, $agent, $permissions, $acteur) {
        // L'agent doit être membre actif de la même exploitation, avec le rôle agent.
        $membre = ExploitationUser::where('exploitation_id', $campagne->exploitation_id)
            ->where('user_id', $agent->id)
            ->where('role', RoleExploitation::Agent)
            ->where('statut', StatutMembre::Actif)
            ->first();

        if (! $membre) {
            throw ValidationException::withMessages([
                'user_id' => "Cet utilisateur n'est pas un agent actif de l'exploitation.",
            ]);
        }

        return CampagneUser::updateOrCreate(
            [
                'campagne_id' => $campagne->id,
                'user_id'     => $agent->id,
            ],
            [
                'exploitation_id'                => $campagne->exploitation_id,
                'affecte_par'                    => $acteur->id,
                'affecte_le'                     => now(),
                'actif'                          => true,
                'peut_enregistrer_activites'     => (bool) ($permissions['activites'] ?? false),
                'peut_enregistrer_traitements'   => (bool) ($permissions['traitements'] ?? false),
                'peut_declarer_recoltes'         => (bool) ($permissions['recoltes'] ?? false),
            ]
        );
    });
}
```

La FK composite `(user_id, exploitation_id)` → `exploitation_user(user_id, exploitation_id)` garantit en base que l'agent est bien membre de la ferme.

---

## 4. `UnitConversionService`

```php
public function convertir(
    string|float $quantite,
    UniteMesure $source,
    UniteMesure $cible
): string {
    if ($source->categorie !== $cible->categorie) {
        throw ValidationException::withMessages([
            'unite_id' => 'Conversion impossible entre deux catégories différentes.',
        ]);
    }

    if (bccomp((string) $quantite, '0', 3) <= 0) {
        throw ValidationException::withMessages([
            'quantite' => 'La quantité doit être strictement positive.',
        ]);
    }

    $enReference = bcmul((string) $quantite, (string) $source->facteur_conversion, 6);
    $resultat    = bcdiv($enReference, (string) $cible->facteur_conversion, 3);

    return $resultat;
}
```

- Même catégorie uniquement : `masse` ↔ `masse`, `volume` ↔ `volume`, `nombre` ↔ `nombre`.
- Les quantités de stock sont stockées dans l'unité canonique de l'intrant (`intrants.unite_id`).
- Les statistiques de récolte sont converties dans l'unité de référence de la catégorie.

---

## 5. `StockService`

### 5.1 Création du stock

```php
public function creerPourIntrant(Intrant $intrant, string $seuil = '0'): Stock
{
    return Stock::firstOrCreate(
        [
            'exploitation_id' => $intrant->exploitation_id,
            'intrant_id'      => $intrant->id,
        ],
        [
            'quantite_disponible' => '0.000',
            'seuil_alerte'        => $seuil,
        ]
    );
}
```

### 5.2 Enregistrement d'un mouvement

```php
public function enregistrerMouvement(
    Stock $stock,
    array $donnees,
    User $acteur
): MouvementStock {
    return DB::transaction(function () use ($stock, $donnees, $acteur) {
        // 1. Verrouiller la ligne de stock et RELIRE le solde.
        $stock = Stock::whereKey($stock->id)
            ->lockForUpdate()
            ->firstOrFail();

        $intrant = $stock->intrant;

        // 2. Convertir la quantité dans l'unité canonique de l'intrant.
        $uniteSource = UniteMesure::whereKey($donnees['unite_id'])->firstOrFail();
        $quantite    = app(UnitConversionService::class)
            ->convertir($donnees['quantite'], $uniteSource, $intrant->unite);

        // 3. Calculer le delta selon le type.
        $type  = TypeMouvementStock::from($donnees['type_mouvement']);
        $delta = $this->delta($type, $quantite);

        // 4. Refuser un solde négatif.
        $nouveauSolde = bcadd((string) $stock->quantite_disponible, $delta, 3);

        if (bccomp($nouveauSolde, '0', 3) < 0) {
            throw ValidationException::withMessages([
                'quantite' => "Stock insuffisant : disponible = {$stock->quantite_disponible} {$intrant->unite->symbole}.",
            ]);
        }

        // 5. Créer le mouvement (quantité toujours positive).
        $mouvement = MouvementStock::create([
            'exploitation_id'     => $stock->exploitation_id,
            'stock_id'            => $stock->id,
            'campagne_id'         => $donnees['campagne_id'] ?? null,
            'unite_id'            => $intrant->unite_id,
            'user_id'             => $acteur->id,
            'type_mouvement'      => $type,
            'quantite'            => $quantite,
            'date_mouvement'      => $donnees['date_mouvement'] ?? now()->toDateString(),
            'motif'               => $donnees['motif'] ?? null,
            'mouvement_origine_id'=> $donnees['mouvement_origine_id'] ?? null,
        ]);

        // 6. Mettre à jour le solde dans la même transaction.
        $stock->update(['quantite_disponible' => $nouveauSolde]);

        // 7. Événements APRÈS le commit (même si appelé dans une transaction externe).
        DB::afterCommit(function () use ($stock, $mouvement) {
            event(new StockUpdated($stock->fresh(), $mouvement));

            if ($stock->fresh()->estCritique()) {
                event(new StockCritical($stock->fresh()));
            }
        });

        return $mouvement;
    });
}

private function delta(TypeMouvementStock $type, string $quantite): string
{
    return match ($type) {
        TypeMouvementStock::Entree,
        TypeMouvementStock::AjustementPositif => $quantite,
        TypeMouvementStock::Sortie,
        TypeMouvementStock::Consommation,
        TypeMouvementStock::AjustementNegatif => '-' . $quantite,
    };
}
```

### 5.3 Concurrence

- Le verrou `SELECT ... FOR UPDATE` sur `stocks` sérialise les mouvements d'un même intrant.
- Le solde est relu **après** le verrou.
- Le `CHECK (quantite_disponible >= 0)` est le garde-fou SQL.
- Deux consommations simultanées ne peuvent pas rendre le stock négatif : la seconde attend, relit le solde et échoue si insuffisant.
- Aucun `UPDATE`/`DELETE` de mouvement : correction par contre-mouvement.

### 5.4 Droits

- Entrée, sortie, ajustement : `gestionnaire` uniquement.
- Consommation : `gestionnaire`, ou agent **via** `TreatmentService` / `ActiviteService` avec la permission correspondante. Un agent ne peut pas appeler directement une route de mouvement libre.

---

## 6. `TreatmentService` — module personnel

### 6.1 Enregistrement

```php
public function enregistrer(Campagne $campagne, array $donnees, User $acteur): Traitement
{
    return DB::transaction(function () use ($campagne, $donnees, $acteur) {
        // 1. Verrouiller la campagne : sérialise avec les contrôles DAR des récoltes.
        $campagne = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

        // 2. Intrant de la même exploitation, phytosanitaire et actif.
        $intrant = Intrant::whereKey($donnees['intrant_id'])
            ->where('is_phytosanitaire', true)
            ->where('actif', true)
            ->firstOrFail();

        if ($intrant->delai_avant_recolte_jours === null) {
            throw ValidationException::withMessages([
                'intrant_id' => "Ce produit n'a pas de DAR défini : traitement impossible.",
            ]);
        }

        // 3. Snapshot + date autorisée.
        $dateTraitement  = CarbonImmutable::parse($donnees['date_traitement']);
        $dar             = (int) $intrant->delai_avant_recolte_jours;
        $dateAutorisee   = app(DarService::class)->calculerDateAutorisee($dateTraitement, $dar);

        // 4. Activité liée (1:1).
        $activite = Activite::create([
            'exploitation_id' => $campagne->exploitation_id,
            'campagne_id'     => $campagne->id,
            'user_id'         => $acteur->id,
            'type'            => TypeActivite::Traitement,
            'description'     => $donnees['description'] ?? "Traitement {$intrant->nom}",
            'date_activite'   => $dateTraitement->toDateString(),
            'cout'            => $donnees['cout'] ?? null,
        ]);

        // 5. Traitement avec snapshot.
        $traitement = Traitement::create([
            'exploitation_id'          => $campagne->exploitation_id,
            'campagne_id'              => $campagne->id,
            'activite_id'              => $activite->id,
            'intrant_id'               => $intrant->id,
            'user_id'                  => $acteur->id,
            'produit_snapshot'         => $intrant->nom,
            'substance_active_snapshot'=> $intrant->substance_active,
            'quantite_appliquee'       => $donnees['quantite_appliquee'],
            'unite_id'                 => $intrant->unite_id,
            'date_traitement'          => $dateTraitement->toDateString(),
            'dar_jours_snapshot'       => $dar,
            'date_recolte_autorisee'   => $dateAutorisee->toDateString(),
        ]);

        // 6. Consommation de stock facultative, dans la même transaction.
        if (! empty($donnees['consommer_stock'])) {
            $stock = $intrant->stock
                ?? app(StockService::class)->creerPourIntrant($intrant);

            $mouvement = app(StockService::class)->enregistrerMouvement(
                [
                    'type_mouvement' => TypeMouvementStock::Consommation,
                    'quantite'       => $donnees['quantite_appliquee'],
                    'unite_id'       => $intrant->unite_id,
                    'campagne_id'    => $campagne->id,
                    'date_mouvement' => $dateTraitement->toDateString(),
                    'motif'          => "Traitement #{$traitement->id} — {$intrant->nom}",
                ],
                $acteur
            );

            $traitement->update(['mouvement_stock_id' => $mouvement->id]);
        }

        app(AuditService::class)->log('traitement.created', $traitement, [
            'produit'                => $traitement->produit_snapshot,
            'dar_jours'              => $traitement->dar_jours_snapshot,
            'date_recolte_autorisee' => $traitement->date_recolte_autorisee->toDateString(),
        ]);

        return $traitement;
    });
}
```

### 6.2 Règles

- Le produit doit être un intrant **phytosanitaire** de la même exploitation.
- Le DAR est **obligatoire** ; `0` est une valeur valide.
- `date_recolte_autorisee = date_traitement + DAR` (jours calendaires).
- Les snapshots ne changent pas si l'intrant est modifié plus tard.
- La photo d'étiquette reste **facultative** et portée par l'intrant (D2).
- Pas de suppression. Une correction est réservée au gestionnaire, avec audit et recalcul de la date autorisée.
- La consommation de stock est facultative et transactionnelle : si le stock est insuffisant, tout le traitement est annulé (rollback).

### 6.3 Correction

```php
public function corriger(Traitement $traitement, array $donnees, User $gestionnaire, string $motif): Traitement
{
    return DB::transaction(function () use ($traitement, $donnees, $gestionnaire, $motif) {
        $campagne = Campagne::whereKey($traitement->campagne_id)->lockForUpdate()->firstOrFail();

        $avant = $traitement->only([
            'date_traitement', 'dar_jours_snapshot', 'date_recolte_autorisee',
        ]);

        $dateTraitement = CarbonImmutable::parse($donnees['date_traitement'] ?? $traitement->date_traitement);
        $dar            = (int) ($donnees['dar_jours_snapshot'] ?? $traitement->dar_jours_snapshot);
        $dateAutorisee  = app(DarService::class)->calculerDateAutorisee($dateTraitement, $dar);

        $traitement->update([
            'date_traitement'        => $dateTraitement->toDateString(),
            'dar_jours_snapshot'     => $dar,
            'date_recolte_autorisee' => $dateAutorisee->toDateString(),
        ]);

        app(AuditService::class)->log('traitement.corrected', $traitement, [
            'motif' => $motif,
            'avant' => $avant,
            'apres' => $traitement->only([
                'date_traitement', 'dar_jours_snapshot', 'date_recolte_autorisee',
            ]),
        ]);

        return $traitement;
    });
}
```

---

## 7. `DarService` — cœur du module personnel

```php
final class DarService
{
    public function calculerDateAutorisee(
        CarbonInterface $dateTraitement,
        int $darJours
    ): CarbonImmutable {
        return CarbonImmutable::parse($dateTraitement)->addDays($darJours);
    }

    public function dateAutorisee(Campagne $campagne): ?CarbonImmutable
    {
        $max = $campagne->traitements()
            ->max('date_recolte_autorisee');

        return $max ? CarbonImmutable::parse($max) : null;
    }

    public function traitementBloquant(
        Campagne $campagne,
        CarbonInterface $dateRecolte
    ): ?Traitement {
        return $campagne->traitements()
            ->where('date_recolte_autorisee', '>', $dateRecolte)
            ->orderByDesc('date_recolte_autorisee')
            ->first();
    }

    public function assertRecolteAutorisee(
        Campagne $campagne,
        CarbonInterface $dateRecolte
    ): void {
        $bloquant = $this->traitementBloquant($campagne, $dateRecolte);

        if ($bloquant) {
            throw ValidationException::withMessages([
                'date_recolte' => sprintf(
                    'Récolte impossible avant le %s : DAR de %d jours après le traitement du %s (%s).',
                    $bloquant->date_recolte_autorisee->format('d/m/Y'),
                    $bloquant->dar_jours_snapshot,
                    $bloquant->date_traitement->format('d/m/Y'),
                    $bloquant->produit_snapshot
                ),
            ]);
        }
    }

    public function estAutorisee(Campagne $campagne, CarbonInterface $dateRecolte): bool
    {
        return $this->traitementBloquant($campagne, $dateRecolte) === null;
    }
}
```

### Règles DAR

- J0 = `date_traitement`.
- Date autorisée = `date_traitement + dar_jours_snapshot` (jours calendaires).
- Une récolte est autorisée si `date_recolte >= date_recolte_autorisee`.
- Le contrôle est refait à la **déclaration**, à la **resoumission** et à la **validation**.
- Seuls les traitements de **la campagne** sont pris en compte.
- Le snapshot protège contre une modification ultérieure de la fiche intrant.
- Le verrou sur la campagne dans `TreatmentService` et `HarvestService` empêche qu'un traitement soit inséré entre le contrôle et l'enregistrement de la récolte.

---

## 8. `HarvestService`

### 8.1 Déclaration

```php
public function declarer(Campagne $campagne, array $donnees, User $acteur): Recolte
{
    return DB::transaction(function () use ($campagne, $donnees, $acteur) {
        $campagne = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

        $dateRecolte = CarbonImmutable::parse($donnees['date_recolte']);
        app(DarService::class)->assertRecolteAutorisee($campagne, $dateRecolte);

        $recolte = Recolte::create([
            'exploitation_id' => $campagne->exploitation_id,
            'campagne_id'     => $campagne->id,
            'user_id'         => $acteur->id,
            'unite_id'        => $donnees['unite_id'],
            'quantite'        => $donnees['quantite'],
            'date_recolte'    => $dateRecolte->toDateString(),
            'statut'          => StatutRecolte::EnAttente,
        ]);

        $this->historiser($recolte, ActionHistoriqueRecolte::Declaration, $acteur, null, $recolte->toArray());

        DB::afterCommit(fn () => event(new HarvestRecorded($recolte)));

        return $recolte;
    });
}
```

### 8.2 Validation

```php
public function valider(Recolte $recolte, User $gestionnaire): Recolte
{
    return DB::transaction(function () use ($recolte, $gestionnaire) {
        $campagne = Campagne::whereKey($recolte->campagne_id)->lockForUpdate()->firstOrFail();
        $recolte->refresh();

        if ($recolte->statut !== StatutRecolte::EnAttente) {
            throw ValidationException::withMessages([
                'statut' => 'Seule une récolte en attente peut être validée.',
            ]);
        }

        // Recontrôle du DAR à la validation.
        app(DarService::class)->assertRecolteAutorisee($campagne, $recolte->date_recolte);

        $recolte->update([
            'statut'      => StatutRecolte::Validee,
            'validee_par' => $gestionnaire->id,
            'validee_le'  => now(),
            'motif_rejet' => null,
        ]);

        $this->historiser($recolte, ActionHistoriqueRecolte::Validation, $gestionnaire);
        app(AuditService::class)->log('harvest.validated', $recolte, [
            'campagne_id' => $campagne->id,
        ]);

        DB::afterCommit(fn () => event(new HarvestValidated($recolte)));

        return $recolte;
    });
}
```

### 8.3 Rejet, resoumission, correction, annulation

| Méthode | Acteur | Statut de départ | Statut final | Règle |
|---|---|---|---|---|
| `rejeter(Recolte, string $motif)` | gestionnaire | `en_attente` | `rejetee` | motif obligatoire ; historique + audit |
| `resoumettre(Recolte, array $data)` | auteur | `rejetee` | `en_attente` | DAR recontrôlé ; `motif_rejet` vidé ; historique avant/après |
| `modifier(Recolte, array $data)` | auteur ou gestionnaire | `en_attente` / `rejetee` | inchangé | DAR recontrôlé si date/quantité change ; historique |
| `corriger(Recolte, array $data, string $motif)` | gestionnaire | `validee` | `validee` | motif obligatoire ; DAR recontrôlé ; historique + audit |
| `annuler(Recolte, string $motif)` | gestionnaire | `en_attente` / `validee` | `annulee` | motif ; historique + audit |

Toutes ces méthodes utilisent `DB::transaction` et `lockForUpdate()` sur la campagne quand le DAR doit être recontrôlé.

### 8.4 Production officielle

```php
public function productionOfficielle(Campagne $campagne): string
{
    $total = '0.000';

    foreach ($campagne->recoltes()->validees()->with('unite')->get() as $recolte) {
        $reference = UniteMesure::where('categorie', $recolte->unite->categorie)
            ->whereNull('unite_reference_id')
            ->firstOrFail();

        $total = bcadd(
            $total,
            app(UnitConversionService::class)->convertir(
                $recolte->quantite,
                $recolte->unite,
                $reference
            ),
            3
        );
    }

    return $total;
}
```

Seules les récoltes `validee` comptent. Les `en_attente`, `rejetee` et `annulee` sont exclues.

---

## 9. `ForecastService`

```php
public function creerVersion(Campagne $campagne, array $donnees, User $acteur): PrevisionRecolte
{
    return DB::transaction(function () use ($campagne, $donnees, $acteur) {
        $campagne = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

        $prochainNumero = (int) $campagne->previsions()->max('numero_version') + 1;

        return PrevisionRecolte::create([
            'exploitation_id'   => $campagne->exploitation_id,
            'campagne_id'       => $campagne->id,
            'unite_id'          => $donnees['unite_id'],
            'user_id'           => $acteur->id,
            'numero_version'    => $prochainNumero,
            'quantite_prevue'   => $donnees['quantite_prevue'],
            'date_recolte_prevue' => $donnees['date_recolte_prevue'],
            'cree_le'           => now(),
        ]);
    });
}
```

- Aucun `update`, aucun `delete`.
- `UNIQUE(campagne_id, numero_version)` est le garde-fou SQL.
- Le verrou sur la campagne évite deux versions avec le même numéro.
- La dernière version = `MAX(numero_version)`.

---

## 10. `FinanceService`

```php
public function enregistrer(Exploitation $exploitation, array $donnees, User $acteur): OperationFinanciere
{
    return DB::transaction(function () use ($exploitation, $donnees, $acteur) {
        $operation = OperationFinanciere::create([
            ...$donnees,
            'exploitation_id' => $exploitation->id,
            'user_id'         => $acteur->id,
        ]);

        $this->invaliderCache($exploitation);

        return $operation;
    });
}

public function resume(Exploitation $exploitation, array $filtres = []): array
{
    $version = Cache::get("agrogest:tenant:{$exploitation->id}:version", 1);
    $cle = "agrogest:finance:{$exploitation->id}:v{$version}:" . md5(json_encode($filtres));

    return Cache::remember($cle, now()->addMinutes(10), function () use ($exploitation, $filtres) {
        $query = OperationFinanciere::forExploitation($exploitation->id);
        // appliquer campagne / période

        $recettes = (clone $query)->where('type', TypeOperationFinanciere::Recette)->sum('montant');
        $depenses = (clone $query)->where('type', TypeOperationFinanciere::Depense)->sum('montant');

        return [
            'recettes' => (string) $recettes,
            'depenses' => (string) $depenses,
            'marge'    => bcsub((string) $recettes, (string) $depenses, 2),
        ];
    });
}
```

- Une seule table pour les deux sens.
- La consommation de stock ne crée **pas** de dépense.
- L'achat d'intrant est une dépense au moment de l'achat.
- Invalidation du cache après chaque écriture.

---

## 11. `DashboardService`

Indicateurs obligatoires :

- nombre de campagnes actives ;
- nombre de parcelles ;
- état des stocks (alertes) ;
- dépenses, recettes, marge ;
- activités récentes ;
- alertes.

Deux indicateurs personnalisés (module DAR) :

1. **Récoltes en attente de validation** : nombre + plus ancienne.
2. **Campagnes sous DAR** : nombre de campagnes dont un traitement interdit encore la récolte aujourd'hui, et **prochaine date de récolte autorisée**. C'est l'indicateur qui met en valeur le module personnel.

```php
public function indicateurs(Exploitation $exploitation, User $user): array
{
    $version = Cache::get("agrogest:tenant:{$exploitation->id}:version", 1);
    $cle = "agrogest:dashboard:{$exploitation->id}:{$user->id}:v{$version}";

    return Cache::remember($cle, now()->addMinutes(10), function () use ($exploitation) {
        $campagnesEnCours = Campagne::forExploitation($exploitation->id)
            ->where('statut', StatutCampagne::EnCours)
            ->count();

        $alertesStock = Stock::forExploitation($exploitation->id)
            ->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
            ->count();

        $sousDar = Traitement::forExploitation($exploitation->id)
            ->where('date_recolte_autorisee', '>', now()->toDateString())
            ->distinct('campagne_id')
            ->count('campagne_id');

        // ... autres agrégats

        return compact('campagnesEnCours', 'alertesStock', 'sousDar', /* ... */);
    });
}
```

- Clé de cache préfixée par l'exploitation + version.
- TTL 10 minutes.
- Invalidation par incrément de `agrogest:tenant:{id}:version` après toute écriture qui change les indicateurs.

---

## 12. `AuditService`

```php
final class AuditService
{
    public function log(
        string $action,
        ?Model $entite = null,
        array $donnees = [],
        ?User $user = null,
        ?int $exploitationId = null
    ): void {
        try {
            AuditLog::create([
                'user_id'         => $user?->id ?? auth()->id(),
                'exploitation_id' => $exploitationId ?? app(TenantContext::class)->id(),
                'action'          => $action,
                'entite_type'     => $entite ? $entite::class : null,
                'entite_id'       => $entite?->getKey(),
                'donnees'         => $donnees,
                'ip_address'      => request()->ip(),
                'user_agent'      => substr((string) request()->userAgent(), 0, 255),
                'created_at'      => now(),
            ]);
        } catch (Throwable $e) {
            // Le journal ne doit jamais casser l'action métier.
            report($e);
        }
    }

    public function accessDenied(Request $request, ?int $exploitationId = null): void
    {
        $this->log('access.denied', null, [
            'path'   => $request->path(),
            'method' => $request->method(),
            'ip'     => $request->ip(),
        ], $request->user(), $exploitationId);
    }
}
```

---

## 13. Events, Listeners, Notifications, Job

### 13.1 Events

| Event | Payload | Déclenché par |
|---|---|---|
| `StockUpdated` | `Stock`, `MouvementStock` | `StockService` après commit |
| `StockCritical` | `Stock` | `StockService` si solde <= seuil |
| `HarvestRecorded` | `Recolte` | `HarvestService::declarer` après commit |
| `HarvestValidated` | `Recolte` | `HarvestService::valider` après commit |

### 13.2 Listeners

| Listener | Event | Action |
|---|---|---|
| `NotifyManagersOfPendingHarvest` | `HarvestRecorded` | notification base aux gestionnaires |
| `SendStockCriticalNotification` | `StockCritical` | notification base + mail aux gestionnaires |
| `InvalidateDashboardCache` | `StockUpdated`, `HarvestValidated` | incrémente la version de cache du tenant |

Les listeners qui envoient des notifications implémentent `ShouldQueue`.

### 13.3 Notifications

| Notification | Canaux | Destinataires | Contenu |
|---|---|---|---|
| `StockCriticalNotification` | `database`, `mail` | gestionnaires actifs | intrant, solde, seuil |
| `HarvestPendingNotification` | `database` | gestionnaires actifs | campagne, quantité, auteur |
| `HarvestValidatedNotification` | `database` | auteur de la récolte | statut, validateur |

Le canal `database` alimente la cloche dans l'interface ; `mail` est réservé aux alertes critiques (Mailpit en local).

### 13.4 Job

`GenerateCampaignReportJob implements ShouldQueue`

- Reçoit `campagne_id` et `user_id` (pas d'objet Eloquent sérialisé).
- Reconstruit le tenant explicitement (`TenantContext::set`).
- Génère un CSV : activités, traitements (avec DAR), récoltes validées, stocks consommés.
- Stocke dans `storage/app/private/reports/{exploitation_id}/campagne-{id}-{timestamp}.csv`.
- Envoie une notification `ReportReadyNotification` à l'utilisateur.
- `QUEUE_CONNECTION=database`, worker via Docker Compose.

### 13.5 Interface et binding (démonstration du cours)

```php
interface ReportGenerator
{
    public function generate(Campagne $campagne): string; // chemin du fichier
}
```

```php
// AppServiceProvider::register()
$this->app->bind(ReportGenerator::class, CsvReportGenerator::class);
```

Le Job dépend de l'interface, pas de l'implémentation : c'est le mécanisme du TD 17.

---

## 14. Cache

| Donnée | Clé | TTL | Invalidation |
|---|---|---|---|
| Indicateurs du tableau de bord | `agrogest:dashboard:{exploitation_id}:{user_id}:v{version}` | 10 min | incrément de version après écriture |
| Résumé financier | `agrogest:finance:{exploitation_id}:v{version}:{hash filtres}` | 10 min | idem |
| Liste des cultures actives | `agrogest:cultures:actives` | 1 h | après modification du référentiel |
| Unités de mesure | `agrogest:unites` | 1 h | après modification du référentiel |

Stratégie d'invalidation : une clé `agrogest:tenant:{id}:version` est incrémentée après toute écriture qui affecte les indicateurs. Les clés dérivées contiennent ce numéro ; les anciennes expirent naturellement. Cela évite de scanner le cache.

---

## 15. API REST et Sanctum

### 15.1 Authentification

- `POST /api/login` : `email`, `password`, `device_name` → vérifie `statut = actif`, crée un token Sanctum.
- `POST /api/logout` : révoque le token courant.
- Toutes les autres routes : `auth:sanctum`.

```php
Route::post('/login', [Api\AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [Api\AuthController::class, 'logout']);

    Route::get('/exploitations', [Api\ExploitationController::class, 'index']);
    Route::get('/exploitations/{exploitation}/campagnes', [Api\CampagneController::class, 'index']);
    Route::get('/campagnes/{campagne}', [Api\CampagneController::class, 'show']);
    Route::get('/campagnes/{campagne}/dar', [Api\DarController::class, 'show']);

    Route::post('/campagnes/{campagne}/traitements', [Api\TraitementController::class, 'store']);
    Route::post('/campagnes/{campagne}/recoltes', [Api\RecolteController::class, 'store']);
    Route::post('/recoltes/{recolte}/validate', [Api\RecolteController::class, 'validate']);
    Route::post('/recoltes/{recolte}/reject', [Api\RecolteController::class, 'reject']);

    Route::get('/stocks', [Api\StockController::class, 'index']);
    Route::post('/stocks/{stock}/mouvements', [Api\StockController::class, 'storeMovement']);
});
```

### 15.2 Règles API

- Validation par Form Requests.
- Réponses JSON via API Resources.
- Codes : `200`, `201`, `204`, `401`, `403`, `404`, `422`.
- Le tenant est vérifié par l'adhésion ; jamais par un `exploitation_id` du corps JSON.
- Les Policies restent la source de vérité ; les abilities Sanctum peuvent ajouter une couche de portée (`campaigns:read`, `harvests:write`).
- `POST /api/campagnes/{campagne}/traitements` renvoie `422` avec le message DAR si la date est bloquée.
- `GET /api/campagnes/{campagne}/dar` renvoie `date_recolte_autorisee`, `jours_restants`, `traitement_bloquant`.

---

## 16. Transactions et gestion des erreurs

| Opération | Transaction | Verrou | Rollback si |
|---|---|---|---|
| Créer exploitation + gestionnaire | oui | — | échec d'une insertion |
| Démarrer campagne | oui | `parcelles` | campagne déjà en cours / statut invalide |
| Mouvement de stock | oui | `stocks` | stock insuffisant / conversion invalide |
| Traitement + activité + consommation | oui | `campagnes` + `stocks` | DAR manquant / stock insuffisant |
| Déclaration / validation récolte | oui | `campagnes` | DAR bloquant / statut invalide |
| Correction récolte | oui | `campagnes` | DAR bloquant / motif manquant |
| Prévision | oui | `campagnes` | doublon de version |
| Finance | oui | — | validation |

### Erreurs métier

- `ValidationException::withMessages([...])` → formulaire (web) ou `422` (API).
- `AuthorizationException` → `403`.
- `ModelNotFoundException` → `404`.
- `QueryException` code `23000` (contrainte unique/FK) → convertir en message métier compréhensible, jamais exposer le SQL.
- Les erreurs techniques sont journalisées (`report()`), pas les secrets.

---

## 17. Ce qui ne doit pas être dans un contrôleur

- Calcul du DAR.
- Calcul du solde de stock.
- Numéro de version de prévision.
- Écriture de l'historique.
- Vérification d'appartenance à l'exploitation.
- Conversion d'unités.
- Génération de rapport.

Le contrôleur valide, autorise, appelle le Service, retourne une Resource ou une redirection.
