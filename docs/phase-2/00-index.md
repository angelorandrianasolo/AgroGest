# AgroGest — Phase 2 : conception détaillée

> **Statut : proposition soumise à validation.**
> Aucune migration, aucun modèle, aucun contrôleur et aucune ligne de code applicatif n'a été créé.
> Le dépôt Git est sur la branche `main` (renommée depuis `master`) et ne contient encore aucun commit.

---

## 1. Cadrage rappelé

| Élément | Décision |
|---|---|
| Formation | ESMIA — Licence 3 SIO — Framework PHP / Laravel — 2026 |
| Type d'exploitation | **Maraîchage** |
| Module personnel | **Suivi des traitements phytosanitaires + gestion du DAR** (délai avant récolte) |
| Contrainte métier | Contrôle obligatoire du DAR avant toute récolte |
| Rôle technique | `gestionnaire` (libellé interface : « Responsable d'exploitation ») |
| Statuts | minuscules + `snake_case` |
| Authentification web | session Laravel |
| Authentification API | Laravel Sanctum (`auth:sanctum`) |
| Base | MySQL 8, InnoDB, `utf8mb4` |
| Exécution | Docker + Docker Compose |
| Git | identité locale au dépôt, branche `main`, aucun `git push` sans autorisation |

---

## 2. Décisions du client intégrées

| Point | Décision | Traduction dans la conception |
|---|---|---|
| 1. Git | identité locale uniquement | `git config --local`, branche `main`, pas de push |
| 2. Traitements | snapshots en base, photo facultative, DAR obligatoire | `traitements` + `DarService` ; photo nullable sur `intrants` |
| 3. Module personnel | maraîchage + phytosanitaire + DAR | module présenté comme personnel dans le rapport et la soutenance |
| 4. Nommage | `gestionnaire`, statuts `snake_case`, libellés FR | enums PHP + colonnes `string` + traductions Blade |
| 5. Auth | session web + Sanctum API | middleware `auth` / `auth:sanctum` |
| 6. Conception | 15 tables métier, `historique_recoltes` ≠ `audit_logs`, isolation, une seule campagne `en_cours` | voir dictionnaire + contraintes |
| 7. Développement | Docker, commits réguliers, pas de push, code simple | plan de développement en fin de document |

---

## 3. Livrables de la Phase 2

| Fichier | Contenu |
|---|---|
| [`01-dictionnaire-de-donnees.md`](01-dictionnaire-de-donnees.md) | dictionnaire détaillé des 15 tables métier + 3 tables support + 1 table technique + tables Laravel |
| [`02-relations-eloquent.md`](02-relations-eloquent.md) | modèles, relations, casts, enums, scopes, traits |
| [`03-autorisations.md`](03-autorisations.md) | rôles, matrice de permissions, Policies, middleware, isolation SaaS |
| [`04-services.md`](04-services.md) | Services métier, transactions, concurrence, events, jobs, notifications, cache |
| [`05-tests-critiques.md`](05-tests-critiques.md) | plan de tests PHPUnit, cas critiques DAR, isolation, concurrence, API |

---

## 4. Synthèse du modèle

### 4.1 Les 15 tables métier (Draw.io)

1. `exploitations`
2. `parcelles`
3. `cultures`
4. `campagnes`
5. `activites`
6. `observations_campagne`
7. `intrants`
8. `unites_mesure`
9. `stocks`
10. `mouvements_stock`
11. `traitements`
12. `recoltes`
13. `historique_recoltes`
14. `previsions_recolte`
15. `operations_financieres`

### 4.2 Tables de support (hors noyau métier)

| Table | Justification |
|---|---|
| `users` | compte global d'authentification ; un utilisateur peut appartenir à plusieurs exploitations |
| `exploitation_user` | appartenance + rôle + statut par exploitation ; permet plusieurs gestionnaires |
| `campagne_user` | affectation d'un agent à une campagne + permissions fines |

### 4.3 Table technique

| Table | Justification |
|---|---|
| `audit_logs` | journal technique des opérations sensibles et des accès refusés ; **distinct** de `historique_recoltes` |

### 4.4 Tables techniques Laravel / Sanctum

`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `notifications`.
Elles ne sont pas des tables métier et sont justifiées séparément dans le rapport.

### 4.5 Règles structurantes

- **Isolation** : toutes les lignes métier portent `exploitation_id` (directement ou via une clé composite) ; les Policies et un scope de tenant s'ajoutent aux contraintes SQL.
- **Une seule campagne `en_cours` par parcelle** : colonne générée `parcelle_active_id` + index `UNIQUE`, doublée d'un verrou `SELECT ... FOR UPDATE` sur la parcelle au démarrage.
- **DAR** : snapshot de `produit`, `substance_active` et `dar_jours` dans `traitements` ; `date_recolte_autorisee = date_traitement + dar_jours` ; contrôle à la déclaration, à la resoumission et à la validation.
- **Récoltes** : `en_attente` → `validee` / `rejetee` ; `annulee` possible ; seules les `validee` comptent dans la production officielle.
- **Historique métier vs audit technique** : `historique_recoltes` raconte la vie d'une récolte (avant/après, motif, auteur) ; `audit_logs` journalise les événements techniques et les refus d'accès.
- **Stock** : mouvement immuable, quantité toujours positive, solde jamais négatif, correction par contre-mouvement, verrou de ligne.
- **Prévisions** : versions immuables, `UQ(campagne_id, numero_version)`, jamais d'écrasement.
- **Finances** : une seule table `depense`/`recette` ; la consommation de stock ne crée pas une seconde dépense.

---

## 5. Points à valider avant les migrations

### D1 — Ajout de `exploitation_id` sur les tables filles de campagne (recommandé)

Le Draw.io ne met pas `exploitation_id` sur `activites`, `observations_campagne`, `traitements`, `recoltes`, `historique_recoltes` et `previsions_recolte`. Pour garantir l'isolation **au niveau SQL** (et pas seulement dans les Services), je propose d'ajouter cette colonne et des **clés étrangères composites** vers `campagnes(id, exploitation_id)`.

- Avantage : une ligne ne peut jamais référencer une campagne d'une autre exploitation, même en cas d'erreur de code.
- Coût : 6 colonnes supplémentaires + quelques index `UQ(id, exploitation_id)`.
- Les 15 tables du Draw.io restent inchangées.
- Alternative si tu préfères rester strictement identique au Draw.io : isolation assurée uniquement par les Policies + Services + tests (moins forte).

**Décision demandée : D1 = oui / non.**

### D2 — Emplacement de la photo d'étiquette

La photo est **facultative**. Je propose de la stocker sur `intrants.photo_etiquette_path` (photo du produit, une seule fois), et non sur chaque traitement. Le traitement garde les snapshots texte (produit, substance active, DAR), ce qui suffit à la traçabilité et évite de dupliquer un fichier.

**Décision demandée : D2 = photo sur `intrants` (recommandé) / photo sur `traitements` / pas de photo.**

### D3 — Valeurs de statuts

Proposition :

| Table | Colonne | Valeurs |
|---|---|---|
| `exploitations` | `statut` | `actif`, `suspendue`, `archivee` |
| `parcelles` | `statut` | `active`, `en_repos`, `archivee` |
| `campagnes` | `statut` | `planifiee`, `en_cours`, `terminee`, `annulee` |
| `recoltes` | `statut` | `en_attente`, `validee`, `rejetee`, `annulee` |
| `exploitation_user` | `statut` | `actif`, `inactif` |
| `users` | `statut` | `actif`, `inactif`, `suspendu` |
| `mouvements_stock` | `type_mouvement` | `entree`, `sortie`, `consommation`, `ajustement_positif`, `ajustement_negatif` |
| `operations_financieres` | `type` | `depense`, `recette` |
| `unites_mesure` | `categorie` | `masse`, `volume`, `nombre` |
| `intrants` | `categorie` | `semence`, `engrais`, `produit_phytosanitaire`, `aliment`, `medicament`, `carburant`, `consommable`, `autre` |

**Décision demandée : D3 = validé / à ajuster.**

### D4 — Rôle `gestionnaire`

Nom technique : `gestionnaire`. Libellés interface : « Responsable d'exploitation » (fiche, listes) et « Gestionnaire » dans les messages courts. Le rôle `agent` garde le libellé « Agent / technicien ».

**Décision demandée : D4 = validé / à ajuster.**

### D5 — Permission des observations

Le Draw.io prévoit trois permissions de campagne : activités, traitements, récoltes. Pour ne pas ajouter une quatrième colonne, une **observation** est couverte par `peut_enregistrer_activites` (c'est un enregistrement de terrain). Un agent peut donc créer une observation s'il peut enregistrer des activités sur la campagne.

**Décision demandée : D5 = validé / ajouter une permission dédiée.**

### D6 — Pas de suppression physique des données métier

Les données métier ne sont jamais supprimées : on archive (`archivee`), on annule (`annulee`), on désactive (`actif = false`) ou on corrige par un mouvement inverse. Cela protège l'historique et la traçabilité. Les clés étrangères métier sont en `RESTRICT`.

**Décision demandée : D6 = validé / à ajuster.**

---

## 6. Ce qui sera fait après validation (Phase 3)

1. Créer le projet Laravel et l'environnement Docker (PHP-FPM, Nginx, MySQL 8, queue worker, Mailpit).
2. Écrire les migrations **dans l'ordre** : référentiels (`users`, `unites_mesure`, `cultures`), racine (`exploitations`), `parcelles`, `campagnes`, `intrants`, `stocks`, `mouvements_stock`, `activites`, `observations_campagne`, `traitements`, `recoltes`, `historique_recoltes`, `previsions_recolte`, `operations_financieres`, puis support (`exploitation_user`, `campagne_user`) et `audit_logs`.
3. Créer les enums, modèles, relations, casts et le trait de tenant.
4. Mettre en place l'authentification web + Sanctum, le middleware de tenant et les Policies.
5. Implémenter les Services, Events/Listeners, Notifications, Job et Cache.
6. Écrire les tests critiques et les factories/seeders.
7. Commiter après chaque étape fonctionnelle vérifiée, sans push.

> **Aucune migration ne sera créée avant ta validation explicite de ce document et des points D1 à D6.**

---

## 7. Checklist de validation

- [ ] D1 — `exploitation_id` + FK composites sur les tables filles : oui / non
- [ ] D2 — photo d'étiquette sur `intrants` (facultative) : oui / non
- [ ] D3 — valeurs de statuts : validées / à ajuster
- [ ] D4 — rôle `gestionnaire` + libellés FR : validé / à ajuster
- [ ] D5 — observations couvertes par `peut_enregistrer_activites` : validé / à ajuster
- [ ] D6 — pas de suppression physique : validé / à ajuster
- [ ] Dictionnaire de données complet : validé
- [ ] Relations Eloquent : validées
- [ ] Règles d'autorisation : validées
- [ ] Services et tests critiques : validés
- [ ] Identité Git (`user.name`, `user.email`) fournie pour le premier commit local
