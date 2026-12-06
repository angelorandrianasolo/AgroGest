# AgroGest — Dictionnaire de données

> Phase 2 — proposition. **Aucune migration n'est créée.**
> SGBD cible : **MySQL 8.0.30+**, moteur **InnoDB**, charset **utf8mb4**, collation **utf8mb4_unicode_ci**.

Légende :

- **†** : colonne ajoutée par rapport au Draw.io pour garantir l'isolation par clé étrangère composite (décision **D1** à valider).
- **‡** : photo facultative de l'étiquette produit (décision **D2** à valider).
- `RESTRICT` : suppression refusée tant que des lignes dépendent de la ligne parente (protection de l'historique).
- `CASCADE` : réservé aux tables d'association et aux tables techniques.
- Les montants sont en **Ariary (MGA)** ; les surfaces en **hectares** ; les quantités dans l'unité canonique de l'intrant.

---

## 1. Conventions générales

| Élément | Convention |
|---|---|
| Clé primaire | `id` — `BIGINT UNSIGNED AUTO_INCREMENT` |
| Clé étrangère | `<table_au_singulier>_id` — `BIGINT UNSIGNED` |
| Horodatage | `created_at`, `updated_at` (`TIMESTAMP NULL`) sauf journaux append-only |
| Booléen | `BOOLEAN` (`TINYINT(1)`) |
| Date | `DATE` pour une date métier, `DATETIME` pour un horodatage |
| Quantité | `DECIMAL(14,3)` pour les stocks, `DECIMAL(12,3)` pour les autres |
| Montant | `DECIMAL(12,2)` |
| Surface | `DECIMAL(10,2)` |
| Taux / conversion | `DECIMAL(18,6)` |
| Statut | `VARCHAR(20)` + enum PHP + validation `Rule::enum` + contrainte `CHECK` |
| Nom de table | pluriel, `snake_case`, en français |
| Suppression métier | jamais de `DELETE` : archivage, annulation, désactivation ou contre-mouvement |

### 1.1 Enums PHP prévus

| Enum | Valeurs |
|---|---|
| `RoleExploitation` | `gestionnaire`, `agent` |
| `StatutMembre` | `actif`, `inactif` |
| `StatutUtilisateur` | `actif`, `inactif`, `suspendu` |
| `StatutExploitation` | `actif`, `suspendue`, `archivee` |
| `StatutParcelle` | `active`, `en_repos`, `archivee` |
| `StatutCampagne` | `planifiee`, `en_cours`, `terminee`, `annulee` |
| `StatutRecolte` | `en_attente`, `validee`, `rejetee`, `annulee` |
| `TypeMouvementStock` | `entree`, `sortie`, `consommation`, `ajustement_positif`, `ajustement_negatif` |
| `TypeOperationFinanciere` | `depense`, `recette` |
| `CategorieUnite` | `masse`, `volume`, `nombre` |
| `CategorieIntrant` | `semence`, `engrais`, `produit_phytosanitaire`, `aliment`, `medicament`, `carburant`, `consommable`, `autre` |
| `GraviteObservation` | `faible`, `moyenne`, `critique` |
| `TypeActivite` | `preparation_terrain`, `semis`, `repiquage`, `fertilisation`, `traitement`, `irrigation`, `recolte`, `entretien`, `autre` |
| `ActionHistoriqueRecolte` | `declaration`, `modification`, `rejet`, `resoumission`, `validation`, `correction`, `annulation` |

---

## 2. Vue d'ensemble et cardinalités

```
exploitations 1 ─── N parcelles
exploitations 1 ─── N campagnes
exploitations 1 ─── N intrants
exploitations 1 ─── N operations_financieres
exploitations 1 ─── N exploitation_user N ─── 1 users
parcelles     1 ─── N campagnes
cultures      1 ─── N campagnes
campagnes     1 ─── N activites
campagnes     1 ─── N observations_campagne
campagnes     1 ─── N traitements
campagnes     1 ─── N recoltes
campagnes     1 ─── N previsions_recolte
campagnes     1 ─── N campagne_user N ─── 1 users (agents affectés)
intrants      1 ─── 0..1 stocks
stocks        1 ─── N mouvements_stock
recoltes      1 ─── N historique_recoltes
activites     1 ─── 0..1 traitements
mouvements_stock 0..1 ─── 1 traitements (consommation liée)
```

| # | Table | Type | Rôle |
|---|---|---|---|
| 1 | `exploitations` | métier | exploitation agricole (tenant SaaS) |
| 2 | `parcelles` | métier | unité de production |
| 3 | `cultures` | métier | référentiel global des cultures maraîchères |
| 4 | `campagnes` | métier | cycle de culture sur une parcelle |
| 5 | `activites` | métier | opérations techniques d'une campagne |
| 6 | `observations_campagne` | métier | observations de terrain (distinctes des activités) |
| 7 | `intrants` | métier | catalogue des intrants d'une exploitation |
| 8 | `unites_mesure` | métier | référentiel global des unités et conversions |
| 9 | `stocks` | métier | solde disponible par intrant et par exploitation |
| 10 | `mouvements_stock` | métier | journal immuable des entrées, sorties, consommations et corrections |
| 11 | `traitements` | métier | traitement phytosanitaire + snapshot produit/DAR |
| 12 | `recoltes` | métier | déclaration, statut, validation |
| 13 | `historique_recoltes` | métier | historique métier d'une récolte (avant/après) |
| 14 | `previsions_recolte` | métier | prévisions versionnées et immuables |
| 15 | `operations_financieres` | métier | dépenses et recettes |
| 16 | `users` | support | comptes globaux d'authentification |
| 17 | `exploitation_user` | support | appartenance, rôle et statut par exploitation |
| 18 | `campagne_user` | support | affectation d'un agent + permissions de campagne |
| 19 | `audit_logs` | technique | journal technique et refus d'accès |

---

## 3. Dictionnaire détaillé

### 3.1 `exploitations` — exploitation agricole

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `nom` | VARCHAR(150) | non | — | — | nom de l'exploitation |
| `localisation` | VARCHAR(255) | non | — | — | commune, région, adresse |
| `type` | VARCHAR(60) | non | `maraichage` | — | type d'exploitation |
| `superficie` | DECIMAL(10,2) | non | — | `CHECK (superficie > 0)` | superficie totale en ha |
| `statut` | VARCHAR(20) | non | `actif` | `CHECK` + index | `actif`, `suspendue`, `archivee` |
| `created_by` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | créateur (premier gestionnaire) |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | dernière modification |

**Index** : `created_by`, `statut`.
**Règle** : à la création, `ExploitationService` crée dans la même transaction une ligne `exploitation_user` avec `role = gestionnaire`, `statut = actif`, `date_adhesion = today`.

---

### 3.2 `parcelles` — unité de production

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK `exploitations(id)` RESTRICT | exploitation propriétaire |
| `code` | VARCHAR(30) | non | — | — | code court (ex. `P-01`) |
| `nom` | VARCHAR(120) | non | — | — | nom lisible |
| `superficie` | DECIMAL(10,2) | non | — | `CHECK (superficie > 0)` | superficie en ha |
| `localisation` | VARCHAR(255) | oui | NULL | — | position dans l'exploitation |
| `statut` | VARCHAR(20) | non | `active` | `CHECK` | `active`, `en_repos`, `archivee` |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (exploitation_id, code)` : code unique dans une exploitation.
- `UNIQUE (id, exploitation_id)` : clé candidate pour les FK composites des campagnes.
- FK `exploitation_id` → `exploitations(id)` `ON DELETE RESTRICT`.

**Index** : `(exploitation_id, statut)`.
**Règle** : la somme des surfaces cultivées des campagnes `en_cours` d'une parcelle ne peut pas dépasser sa superficie ; vérifié dans `CampaignService` (règle applicative, pas de CHECK inter-tables).

---

### 3.3 `cultures` — référentiel maraîcher global

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `nom` | VARCHAR(100) | non | — | UNIQUE | tomate, carotte, laitue… |
| `description` | TEXT | oui | NULL | — | description / conseils |
| `actif` | BOOLEAN | non | 1 | — | culture disponible à la sélection |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Justification** : référentiel partagé, non rattaché à une exploitation. Il ne contient aucune donnée confidentielle. Il est seedé avec des cultures maraîchères originales.

---

### 3.4 `campagnes` — cycle de culture

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK composite | exploitation |
| `parcelle_id` | BIGINT UNSIGNED | non | — | FK composite | parcelle cultivée |
| `culture_id` | BIGINT UNSIGNED | non | — | FK `cultures(id)` RESTRICT | culture |
| `nom` | VARCHAR(120) | non | — | — | ex. « Tomate saison 2026 » |
| `variete` | VARCHAR(100) | oui | NULL | — | variété |
| `date_debut_prevue` | DATE | non | — | — | début prévu |
| `date_fin_prevue` | DATE | non | — | `CHECK >= date_debut_prevue` | fin prévue |
| `date_debut_reelle` | DATE | oui | NULL | — | renseignée au démarrage |
| `date_fin_reelle` | DATE | oui | NULL | — | renseignée à la clôture |
| `superficie_cultivee` | DECIMAL(10,2) | non | — | `CHECK > 0` | surface réellement cultivée |
| `statut` | VARCHAR(20) | non | `planifiee` | `CHECK` | `planifiee`, `en_cours`, `terminee`, `annulee` |
| `parcelle_active_id` | BIGINT UNSIGNED | oui | généré | **UNIQUE** | `CASE WHEN statut = 'en_cours' THEN parcelle_id ELSE NULL END` STORED |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (id, exploitation_id)` : cible des FK composites des tables filles.
- `UNIQUE (parcelle_active_id)` : **une seule campagne `en_cours` par parcelle**. MySQL autorise plusieurs `NULL` dans un index unique : les campagnes `planifiee`, `terminee` ou `annulee` ne bloquent pas.
- FK `(parcelle_id, exploitation_id)` → `parcelles(id, exploitation_id)` RESTRICT : la parcelle doit appartenir à la même exploitation.
- FK `culture_id` → `cultures(id)` RESTRICT.

**Index** : `(exploitation_id, statut)`, `(parcelle_id, statut)`, `(date_debut_prevue)`.
**Règles** :
- `date_debut_reelle` reste `NULL` tant que la campagne est `planifiee`.
- Le passage à `en_cours` se fait dans une transaction avec `SELECT ... FOR UPDATE` sur la parcelle, puis vérification qu'aucune autre campagne n'est `en_cours`, puis mise à jour. L'index unique est le garde-fou SQL.
- Une campagne `terminee` ou `annulee` ne peut plus être démarrée.
- Plusieurs campagnes `planifiee` sont autorisées sur la même parcelle.

---

### 3.5 `activites` — opérations techniques

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur |
| `type` | VARCHAR(40) | non | — | `CHECK` | type d'activité |
| `description` | TEXT | oui | NULL | — | détail |
| `date_activite` | DATE | non | — | — | date de réalisation |
| `cout` | DECIMAL(12,2) | oui | NULL | `CHECK (cout >= 0)` | coût indicatif |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (id, exploitation_id)` : cible de la FK composite de `traitements.activite_id`.
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT.
- FK `exploitation_id` → `exploitations(id)` RESTRICT.
- FK `user_id` → `users(id)` RESTRICT.

**Index** : `(campagne_id, date_activite)`, `(exploitation_id, date_activite)`, `(type)`.
**Règle** : `cout` est un indicateur technique. Il ne remplace pas une opération financière : le tableau de bord financier lit uniquement `operations_financieres` pour éviter les doubles comptages.

---

### 3.6 `observations_campagne` — observations de terrain

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur |
| `description` | TEXT | non | — | — | observation |
| `gravite` | VARCHAR(20) | oui | NULL | `CHECK` | `faible`, `moyenne`, `critique` |
| `date_observation` | DATE | non | — | — | date |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** : FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT ; FK `exploitation_id` → `exploitations(id)` RESTRICT ; FK `user_id` → `users(id)` RESTRICT.
**Index** : `(campagne_id, date_observation)`, `(exploitation_id, gravite)`.
**Justification** : table distincte des activités, comme demandé dans le Draw.io ; une observation n'est pas une opération technique et n'a pas de coût.

---

### 3.7 `intrants` — catalogue des intrants

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK `exploitations(id)` RESTRICT | tenant |
| `unite_id` | BIGINT UNSIGNED | non | — | FK `unites_mesure(id)` RESTRICT | **unité canonique** de stock |
| `nom` | VARCHAR(150) | non | — | — | nom commercial / courant |
| `categorie` | VARCHAR(40) | non | — | `CHECK` | catégorie |
| `actif` | BOOLEAN | non | 1 | — | disponible à la saisie |
| `is_phytosanitaire` | BOOLEAN | non | 0 | — | produit phytosanitaire |
| `substance_active` | VARCHAR(150) | oui | NULL | — | obligatoire si phytosanitaire |
| `delai_avant_recolte_jours` | SMALLINT UNSIGNED | oui | NULL | `CHECK >= 0` | DAR en jours calendaires |
| `photo_etiquette_path` ‡ | VARCHAR(255) | oui | NULL | — | photo **facultative** de l'étiquette |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (exploitation_id, nom)` : un nom d'intrant unique par exploitation.
- `UNIQUE (id, exploitation_id)` : cible des FK composites de `stocks` et `traitements`.
- `CHECK (delai_avant_recolte_jours IS NULL OR delai_avant_recolte_jours >= 0)`.
- `CHECK (is_phytosanitaire = 0 OR (substance_active IS NOT NULL AND delai_avant_recolte_jours IS NOT NULL))` : un produit phytosanitaire doit avoir une substance active et un DAR. Un DAR de `0` est valide (récolte possible le jour même).

**Index** : `(exploitation_id, categorie, actif)`, `(is_phytosanitaire)`.
**Règle photo** : stockage sur disque privé (`storage/app/private/etiquettes/{exploitation_id}/`), validation `image` + `mimes:jpg,jpeg,png,webp` + `max:2048` (2 Mo). Aucune URL publique. La photo n'est **jamais obligatoire**.

---

### 3.8 `unites_mesure` — référentiel et conversions

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `nom` | VARCHAR(50) | non | — | — | kilogramme, gramme, litre… |
| `symbole` | VARCHAR(15) | non | — | UNIQUE | `kg`, `g`, `L`, `mL`, `unite` |
| `categorie` | VARCHAR(10) | non | — | `CHECK` | `masse`, `volume`, `nombre` |
| `unite_reference_id` | BIGINT UNSIGNED | oui | NULL | FK self RESTRICT | unité de référence de la catégorie |
| `facteur_conversion` | DECIMAL(18,6) | non | 1 | `CHECK > 0` | 1 unité = `facteur` unité de référence |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Règles** :
- Une unité de référence a `unite_reference_id = NULL` et `facteur_conversion = 1`.
- Les autres unités pointent vers la référence de **même catégorie**.
- Formule : `quantite_reference = quantite × facteur_conversion`.
- Conversion interdite entre catégories (`masse` ↔ `volume` interdit). Vérifié par `UnitConversionService` et par les Form Requests.
- Exemples seedés : `kg` (masse, réf, 1), `g` (0,001), `tonne` (1000), `L` (volume, réf, 1), `mL` (0,001), `unite` (nombre, réf, 1), `douzaine` (12), `centaine` (100).

---

### 3.9 `stocks` — solde par intrant

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `intrant_id` | BIGINT UNSIGNED | non | — | FK composite | intrant |
| `quantite_disponible` | DECIMAL(14,3) | non | 0 | `CHECK >= 0` | solde dans l'unité canonique |
| `seuil_alerte` | DECIMAL(14,3) | non | 0 | `CHECK >= 0` | seuil d'alerte |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (exploitation_id, intrant_id)` : une seule ligne de stock par intrant.
- `UNIQUE (id, exploitation_id)` : cible de la FK composite des mouvements.
- FK `(intrant_id, exploitation_id)` → `intrants(id, exploitation_id)` RESTRICT.
- `CHECK (quantite_disponible >= 0)` : **le stock ne devient jamais négatif**, même en cas de bug applicatif.
- `CHECK (seuil_alerte >= 0)`.

**Index** : `(exploitation_id)`.
**Règle** : la ligne de stock est créée en même temps que l'intrant (`StockService::createForIntrant`), dans une transaction. Le solde est toujours exprimé dans l'unité canonique de l'intrant.

---

### 3.10 `mouvements_stock` — journal immuable

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `stock_id` | BIGINT UNSIGNED | non | — | FK composite | stock concerné |
| `campagne_id` | BIGINT UNSIGNED | oui | NULL | FK composite | campagne liée (consommation) |
| `unite_id` | BIGINT UNSIGNED | non | — | FK `unites_mesure(id)` RESTRICT | unité canonique |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur |
| `type_mouvement` | VARCHAR(30) | non | — | `CHECK` | sens du mouvement |
| `quantite` | DECIMAL(14,3) | non | — | `CHECK > 0` | toujours positive |
| `date_mouvement` | DATE | non | — | — | date effective |
| `motif` | VARCHAR(255) | oui | NULL | — | raison / référence |
| `mouvement_origine_id` | BIGINT UNSIGNED | oui | NULL | FK self RESTRICT | mouvement corrigé |
| `created_at` | TIMESTAMP | oui | NULL | — | horodatage |
| `updated_at` | TIMESTAMP | oui | NULL | — | (aucune mise à jour métier) |

**Contraintes** :
- FK `(stock_id, exploitation_id)` → `stocks(id, exploitation_id)` RESTRICT.
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT, `campagne_id` nullable.
- FK `unite_id` → `unites_mesure(id)` RESTRICT.
- FK `user_id` → `users(id)` RESTRICT.
- FK `mouvement_origine_id` → `mouvements_stock(id)` RESTRICT.
- `CHECK (quantite > 0)`.

**Index** : `(stock_id, date_mouvement)`, `(exploitation_id, date_mouvement)`, `(campagne_id)`.
**Règles** :
- **Aucun `UPDATE` ni `DELETE`** applicatif. Correction = nouveau mouvement de type opposé avec `mouvement_origine_id`.
- Sens : `entree` (+), `ajustement_positif` (+), `sortie` (−), `consommation` (−), `ajustement_negatif` (−).
- `sortie` = perte / don / sortie hors campagne ; `consommation` = usage sur une campagne.
- Un agent ne peut créer que des `consommation`, et seulement via le Service de l'activité ou du traitement autorisé.

---

### 3.11 `traitements` — traitement phytosanitaire et snapshot DAR

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne traitée |
| `activite_id` | BIGINT UNSIGNED | non | — | FK composite + **UNIQUE** | activité `traitement` 1:1 |
| `intrant_id` | BIGINT UNSIGNED | non | — | FK composite | produit utilisé |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | applicateur / auteur |
| `produit_snapshot` | VARCHAR(150) | non | — | — | nom du produit au moment du traitement |
| `substance_active_snapshot` | VARCHAR(150) | oui | NULL | — | substance active au moment du traitement |
| `quantite_appliquee` | DECIMAL(12,3) | non | — | `CHECK > 0` | quantité totale appliquée |
| `unite_id` | BIGINT UNSIGNED | non | — | FK `unites_mesure(id)` RESTRICT | unité canonique de l'intrant |
| `date_traitement` | DATE | non | — | — | J0 |
| `dar_jours_snapshot` | SMALLINT UNSIGNED | non | — | `CHECK >= 0` | DAR figé au moment du traitement |
| `date_recolte_autorisee` | DATE | non | — | — | `date_traitement + dar_jours_snapshot` |
| `mouvement_stock_id` | BIGINT UNSIGNED | oui | NULL | FK composite + **UNIQUE** | consommation de stock liée |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification (correction gestionnaire) |

**Contraintes** :
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT.
- FK `(activite_id, exploitation_id)` → `activites(id, exploitation_id)` RESTRICT.
- FK `(intrant_id, exploitation_id)` → `intrants(id, exploitation_id)` RESTRICT.
- FK `(mouvement_stock_id, exploitation_id)` → `mouvements_stock(id, exploitation_id)` RESTRICT, nullable.
- FK `unite_id` → `unites_mesure(id)` RESTRICT ; FK `user_id` → `users(id)` RESTRICT.
- `UNIQUE (activite_id)` : un traitement = une activité.
- `UNIQUE (mouvement_stock_id)` : un mouvement de consommation au plus par traitement.
- `CHECK (quantite_appliquee > 0)` ; `CHECK (dar_jours_snapshot >= 0)`.

**Index** : `(campagne_id, date_traitement)`, `(exploitation_id, date_recolte_autorisee)`, `(intrant_id)`.
**Règles** :
- `produit_snapshot`, `substance_active_snapshot` et `dar_jours_snapshot` sont copiés depuis l'intrant **au moment de l'enregistrement**. Si la fiche intrant est modifiée plus tard, le traitement conserve ses valeurs.
- `date_recolte_autorisee` est calculée par `DarService`, jamais saisie librement.
- Le produit doit être un intrant `is_phytosanitaire = true` de la **même exploitation**.
- Pas de suppression. Une correction est réservée au gestionnaire et tracée dans `audit_logs` ; `produit_snapshot` reste inchangé.
- La photo d'étiquette n'est **pas** exigée ici : elle est portée par l'intrant (D2).

---

### 3.12 `recoltes` — déclaration et validation

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur de la déclaration |
| `unite_id` | BIGINT UNSIGNED | non | — | FK `unites_mesure(id)` RESTRICT | unité de la quantité |
| `quantite` | DECIMAL(12,3) | non | — | `CHECK > 0` | quantité récoltée |
| `date_recolte` | DATE | non | — | — | date de récolte |
| `statut` | VARCHAR(20) | non | `en_attente` | `CHECK` + index | `en_attente`, `validee`, `rejetee`, `annulee` |
| `validee_par` | BIGINT UNSIGNED | oui | NULL | FK `users(id)` RESTRICT | gestionnaire validateur |
| `validee_le` | DATETIME | oui | NULL | — | date/heure de validation |
| `motif_rejet` | VARCHAR(255) | oui | NULL | — | obligatoire si `rejetee` |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT.
- FK `unite_id` → `unites_mesure(id)` RESTRICT ; FK `user_id` / `validee_par` → `users(id)` RESTRICT.
- `UNIQUE (id, exploitation_id)` : cible de la FK composite de `historique_recoltes`.
- `CHECK (quantite > 0)`.
- `CHECK (statut <> 'rejetee' OR motif_rejet IS NOT NULL)`.
- `CHECK (statut <> 'validee' OR (validee_par IS NOT NULL AND validee_le IS NOT NULL))`.

**Index** : `(campagne_id, statut)`, `(exploitation_id, date_recolte)`, `(statut)`.
**Règles** :
- Seules les récoltes `validee` alimentent la production officielle et les statistiques.
- L'auteur peut modifier tant que `en_attente`, et corriger après `rejetee` puis resoumettre (`en_attente`).
- Un gestionnaire peut rejeter (motif obligatoire), valider, corriger une récolte `validee` (le statut reste `validee`, avec historique avant/après) ou annuler.
- Le DAR est recontrôlé à la déclaration, à la resoumission et à la validation.

---

### 3.13 `historique_recoltes` — historique métier

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `recolte_id` | BIGINT UNSIGNED | non | — | FK composite | récolte concernée |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur de l'action |
| `action` | VARCHAR(30) | non | — | `CHECK` | `declaration`, `modification`, `rejet`, `resoumission`, `validation`, `correction`, `annulation` |
| `anciennes_valeurs` | JSON | oui | NULL | — | champs modifiés avant |
| `nouvelles_valeurs` | JSON | oui | NULL | — | champs modifiés après |
| `motif` | VARCHAR(255) | oui | NULL | — | motif du rejet / de la correction |
| `date_action` | DATETIME | non | — | index | horodatage de l'action |

**Contraintes** :
- FK `(recolte_id, exploitation_id)` → `recoltes(id, exploitation_id)` RESTRICT.
- FK `user_id` → `users(id)` RESTRICT.
- **Pas de `updated_at`** : table append-only.

**Index** : `(recolte_id, date_action)`, `(exploitation_id, date_action)`.
**Règles** :
- Chaque transition écrit une ligne : déclaration, modification, rejet, resoumission, validation, correction, annulation.
- `anciennes_valeurs` / `nouvelles_valeurs` contiennent uniquement les champs modifiés, en JSON. Les montants/quantités sont sérialisés en chaînes pour éviter les erreurs d'arrondi.
- **Ne pas confondre** avec `audit_logs` : ici, c'est l'histoire métier d'une récolte, lisible par le gestionnaire ; `audit_logs` est technique et transversal.

---

### 3.14 `previsions_recolte` — versions immuables

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` † | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne |
| `unite_id` | BIGINT UNSIGNED | non | — | FK `unites_mesure(id)` RESTRICT | unité de la prévision |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur |
| `numero_version` | SMALLINT UNSIGNED | non | — | **UNIQUE avec campagne** | 1, 2, 3… |
| `quantite_prevue` | DECIMAL(12,3) | non | — | `CHECK > 0` | quantité estimée |
| `date_recolte_prevue` | DATE | non | — | — | date estimée |
| `cree_le` | DATETIME | non | — | — | horodatage de création |

**Contraintes** :
- `UNIQUE (campagne_id, numero_version)`.
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT.
- FK `unite_id` → `unites_mesure(id)` RESTRICT ; FK `user_id` → `users(id)` RESTRICT.

**Index** : `(campagne_id, numero_version)`, `(exploitation_id, date_recolte_prevue)`.
**Règles** :
- Chaque nouvelle prévision crée une **nouvelle ligne** ; aucune version antérieure n'est mise à jour ni supprimée.
- `numero_version = MAX(numero_version) + 1` pour la campagne, calculé sous verrou (`lockForUpdate`) + index unique en garde-fou.
- La dernière version est celle qui a le numéro le plus élevé.
- Aucun `updated_at` : versions immuables.

---

### 3.15 `operations_financieres` — dépenses et recettes

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK `exploitations(id)` RESTRICT | tenant |
| `campagne_id` | BIGINT UNSIGNED | oui | NULL | FK composite | campagne facultative |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | auteur |
| `type` | VARCHAR(10) | non | — | `CHECK` | `depense`, `recette` |
| `categorie` | VARCHAR(60) | non | — | — | catégorie |
| `montant` | DECIMAL(12,2) | non | — | `CHECK > 0` | montant |
| `date_operation` | DATE | non | — | index | date |
| `description` | VARCHAR(255) | oui | NULL | — | libellé |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` RESTRICT, nullable.
- FK `exploitation_id` → `exploitations(id)` RESTRICT ; FK `user_id` → `users(id)` RESTRICT.
- `CHECK (montant > 0)`.

**Index** : `(exploitation_id, date_operation)`, `(exploitation_id, type)`, `(campagne_id)`.
**Catégories proposées** : `intrants`, `main_oeuvre`, `alimentation`, `traitement`, `transport`, `energie`, `vente_recolte`, `vente_produit`, `autre`.
**Règles** :
- Une seule table pour les deux sens ; `type` distingue `depense` et `recette`.
- Marge simplifiée = `SUM(recette) − SUM(depense)`.
- **Anti-double comptage** : l'achat d'un intrant est enregistré en `depense` au moment de l'achat ; la consommation de stock ne crée pas une seconde dépense.

---

### 3.16 `users` — comptes globaux (support)

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `nom` | VARCHAR(120) | non | — | — | nom affiché |
| `email` | VARCHAR(190) | non | — | UNIQUE | identifiant de connexion |
| `email_verified_at` | TIMESTAMP | oui | NULL | — | vérification e-mail |
| `password` | VARCHAR(255) | non | — | — | hash bcrypt/argon |
| `is_platform_admin` | BOOLEAN | non | 0 | index | administrateur plateforme |
| `statut` | VARCHAR(20) | non | `actif` | `CHECK` | `actif`, `inactif`, `suspendu` |
| `remember_token` | VARCHAR(100) | oui | NULL | — | « se souvenir de moi » |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Règles** :
- **Aucun rôle métier sur `users`** : le rôle est porté par `exploitation_user`, car un utilisateur peut appartenir à plusieurs exploitations avec des rôles différents.
- `is_platform_admin` suit la méthode du TD 10 (`$user->is_admin`). Il ne donne **aucun accès métier automatique** aux exploitations.
- Un utilisateur `inactif` ou `suspendu` ne peut pas se connecter.
- `nom` est utilisé à la place de `name` pour rester cohérent avec le reste du modèle français ; le formulaire Blade affiche « Nom ».

---

### 3.17 `exploitation_user` — appartenance et rôle (support)

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `user_id` | BIGINT UNSIGNED | non | — | FK `users(id)` CASCADE | utilisateur |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK `exploitations(id)` CASCADE | exploitation |
| `role` | VARCHAR(20) | non | — | `CHECK` | `gestionnaire`, `agent` |
| `statut` | VARCHAR(20) | non | `actif` | `CHECK` | `actif`, `inactif` |
| `date_adhesion` | DATE | non | — | — | date d'entrée |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (user_id, exploitation_id)` : une adhésion par couple.
- FK `user_id` → `users(id)` CASCADE ; FK `exploitation_id` → `exploitations(id)` CASCADE.
- L'index unique `(user_id, exploitation_id)` sert aussi de cible à la FK composite de `campagne_user`.

**Index** : `(exploitation_id, role, statut)`.
**Règles** :
- Plusieurs `gestionnaire` par exploitation sont autorisés.
- Il doit toujours rester **au moins un gestionnaire actif** ; vérifié par `ExploitationService` (avant désactivation ou changement de rôle).
- Le créateur de l'exploitation devient le premier `gestionnaire` dans la transaction de création.
- Seuls des utilisateurs **déjà inscrits** peuvent être ajoutés (pas d'invitation/création de compte par un gestionnaire).

---

### 3.18 `campagne_user` — affectation d'un agent (support)

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `exploitation_id` | BIGINT UNSIGNED | non | — | FK composite | tenant |
| `campagne_id` | BIGINT UNSIGNED | non | — | FK composite | campagne |
| `user_id` | BIGINT UNSIGNED | non | — | FK composite | agent |
| `affecte_par` | BIGINT UNSIGNED | non | — | FK `users(id)` RESTRICT | gestionnaire qui affecte |
| `affecte_le` | DATETIME | non | — | — | date d'affectation |
| `actif` | BOOLEAN | non | 1 | — | affectation active |
| `peut_enregistrer_activites` | BOOLEAN | non | 0 | — | permission activités + observations |
| `peut_enregistrer_traitements` | BOOLEAN | non | 0 | — | permission traitements |
| `peut_declarer_recoltes` | BOOLEAN | non | 0 | — | permission récoltes |
| `created_at` | TIMESTAMP | oui | NULL | — | création |
| `updated_at` | TIMESTAMP | oui | NULL | — | modification |

**Contraintes** :
- `UNIQUE (campagne_id, user_id)` : une affectation par couple.
- FK `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` CASCADE.
- FK `(user_id, exploitation_id)` → `exploitation_user(user_id, exploitation_id)` CASCADE : **l'agent doit être membre de la même exploitation**.
- FK `affecte_par` → `users(id)` RESTRICT.

**Index** : `(user_id, actif)`, `(exploitation_id)`.
**Règles** :
- Seul un `gestionnaire` de l'exploitation peut affecter un agent.
- Un agent doit être membre actif de l'exploitation, avec le rôle `agent`.
- `actif = false` révoque l'accès sans supprimer l'historique.
- Les permissions sont vérifiées côté serveur à chaque action, en plus des Policies.

---

### 3.19 `audit_logs` — journal technique (hors 15 tables métier)

| Colonne | Type | Null | Défaut | Contrainte | Description |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | non | auto | PK | identifiant |
| `user_id` | BIGINT UNSIGNED | oui | NULL | FK `users(id)` SET NULL | acteur (ou NULL si anonyme) |
| `exploitation_id` | BIGINT UNSIGNED | oui | NULL | FK `exploitations(id)` SET NULL | tenant concerné |
| `action` | VARCHAR(80) | non | — | index | ex. `access.denied`, `harvest.validated`, `stock.adjusted` |
| `entite_type` | VARCHAR(120) | oui | NULL | index morph | classe / alias de l'entité |
| `entite_id` | BIGINT UNSIGNED | oui | NULL | index morph | identifiant de l'entité |
| `donnees` | JSON | oui | NULL | — | contexte utile (jamais de secret) |
| `ip_address` | VARCHAR(45) | oui | NULL | — | IPv4 / IPv6 |
| `user_agent` | VARCHAR(255) | oui | NULL | — | navigateur / client |
| `created_at` | TIMESTAMP | oui | NULL | index | horodatage |

**Contraintes** : FK `user_id` → `users(id)` SET NULL ; FK `exploitation_id` → `exploitations(id)` SET NULL.
**Index** : `(exploitation_id, created_at)`, `(entite_type, entite_id)`, `(action, created_at)`.
**Règles** :
- Append-only ; aucune modification ni suppression.
- Journalise : refus d'accès (403), opérations sensibles (validation/correction de récolte, ajustement de stock, changement de rôle), échecs de jobs.
- **Ne contient jamais** : mot de passe, token, secret, contenu de fichier.
- Distinct de `historique_recoltes` : `audit_logs` est technique et transversal ; `historique_recoltes` est l'historique métier lisible d'une récolte.

---

## 4. Tables techniques Laravel / Sanctum (non métier)

| Table | Justification |
|---|---|
| `migrations` | suivi des migrations Laravel |
| `password_reset_tokens` | réinitialisation de mot de passe |
| `sessions` | sessions web (`SESSION_DRIVER=database`) |
| `cache`, `cache_locks` | cache des indicateurs et verrous de cache |
| `jobs`, `job_batches`, `failed_jobs` | file d'attente (`QUEUE_CONNECTION=database`) |
| `personal_access_tokens` | tokens Sanctum pour l'API |
| `notifications` | notifications en base (alertes de stock, récolte à valider) |

Ces tables sont créées par Laravel/Sanctum et ne comptent pas dans les 15 tables métier. Elles seront justifiées séparément dans le rapport.

---

## 5. Contraintes transversales et isolation

### 5.1 Clés étrangères composites

Pour chaque table fille, la FK composite vérifie **à la fois** l'identifiant du parent et l'appartenance à la même exploitation :

| Table fille | FK composite | Effet |
|---|---|---|
| `campagnes` | `(parcelle_id, exploitation_id)` → `parcelles(id, exploitation_id)` | une campagne ne peut pas utiliser la parcelle d'une autre ferme |
| `activites` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `observations_campagne` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `traitements` | `(campagne_id, exploitation_id)`, `(activite_id, exploitation_id)`, `(intrant_id, exploitation_id)`, `(mouvement_stock_id, exploitation_id)` | aucune référence croisée |
| `recoltes` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `historique_recoltes` | `(recolte_id, exploitation_id)` → `recoltes(id, exploitation_id)` | idem |
| `previsions_recolte` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `stocks` | `(intrant_id, exploitation_id)` → `intrants(id, exploitation_id)` | idem |
| `mouvements_stock` | `(stock_id, exploitation_id)` → `stocks(id, exploitation_id)` ; `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `operations_financieres` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` | idem |
| `campagne_user` | `(campagne_id, exploitation_id)` → `campagnes(id, exploitation_id)` ; `(user_id, exploitation_id)` → `exploitation_user(user_id, exploitation_id)` | l'agent affecté est membre de la même ferme |

Chaque table parente concernée porte un `UNIQUE (id, exploitation_id)`.

### 5.2 Défense en profondeur

| Couche | Moyen |
|---|---|
| Base de données | FK, FK composites, `UNIQUE`, `CHECK`, colonne générée |
| Modèle | trait `BelongsToExploitation` + scope de tenant |
| Middleware | `EnsureExploitationMember` : adhésion active + exploitation courante |
| Policy | `Gate::authorize` dans chaque contrôleur |
| Service | `exploitation_id` toujours déduit du contexte serveur, jamais du formulaire |
| Test | test d'isolation A/B + test de règle critique |

### 5.3 Index de performance prévus

- `campagnes (exploitation_id, statut)`, `(parcelle_id, statut)`
- `activites (exploitation_id, date_activite)`, `(campagne_id, date_activite)`
- `recoltes (exploitation_id, date_recolte)`, `(campagne_id, statut)`
- `traitements (exploitation_id, date_recolte_autorisee)`, `(campagne_id, date_traitement)`
- `mouvements_stock (exploitation_id, date_mouvement)`, `(stock_id, date_mouvement)`
- `operations_financieres (exploitation_id, date_operation)`, `(exploitation_id, type)`
- `audit_logs (exploitation_id, created_at)`, `(action, created_at)`

---

## 6. Règles critiques récapitulées

| Règle | Implémentation | Test |
|---|---|---|
| Une seule campagne `en_cours` par parcelle | colonne générée + `UNIQUE` + `lockForUpdate` | `CampaignStatusTest` |
| DAR obligatoire | snapshot + `DarService` + contrôle déclaration/resoumission/validation | `HarvestDarTest` |
| Stock jamais négatif | `CHECK`, `lockForUpdate`, Service transactionnel | `StockConcurrencyTest` |
| Récolte officielle = `validee` uniquement | scope `validee` + Service | `HarvestWorkflowTest` |
| Versions de prévision immuables | `UQ(campagne_id, numero_version)`, insert only | `ForecastVersionTest` |
| Pas de double dépense | une seule table financière + règle métier | `FinanceTest` |
| Isolation A/B | FK composites + Policies + tenant | `TenantIsolationTest` |
| Historique ≠ audit | deux tables, deux usages | `HarvestHistoryTest` |

---

## 7. Ordre de création des migrations (Phase 3, après validation)

1. `users` (Laravel + `is_platform_admin`, `statut`)
2. `unites_mesure`
3. `cultures`
4. `exploitations`
5. `parcelles`
6. `campagnes`
7. `intrants`
8. `stocks`
9. `mouvements_stock`
10. `activites`
11. `observations_campagne`
12. `traitements`
13. `recoltes`
14. `historique_recoltes`
15. `previsions_recolte`
16. `operations_financieres`
17. `exploitation_user`
18. `campagne_user`
19. `audit_logs`
20. tables Laravel/Sanctum (`sessions`, `cache`, `jobs`, `notifications`, `personal_access_tokens`)

> Cet ordre respecte les dépendances des clés étrangères. Les FK composites sont ajoutées après la création des tables parentes et de leurs index `UNIQUE (id, exploitation_id)`.

---

## 8. Points restant à confirmer

- **D1** : ajout de `exploitation_id` sur les 6 tables filles + FK composites (recommandé).
- **D2** : photo d'étiquette sur `intrants` (recommandé) ou sur `traitements`.
- **D3** : valeurs de statuts listées en 1.1.
- **D4** : rôle technique `gestionnaire`, libellé « Responsable d'exploitation ».
- **D5** : observations couvertes par `peut_enregistrer_activites`.
- **D6** : aucune suppression physique des données métier.
