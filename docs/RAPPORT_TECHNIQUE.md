# Rapport technique — AgroGest

> Base de rédaction pour le livrable académique (à exporter en PDF, 15–25 pages hors annexes).
> Projet : AgroGest — Application web de gestion et de suivi des activités agricoles (maraîchage).

## 1. Contexte du projet
AgroGest répond au besoin de digitaliser la gestion d'exploitations maraîchères. Les petites exploitations suivent souvent les campagnes, intrants, traitements, récoltes et dépenses sur papier ou tableur, ce qui entraîne des pertes d'information, des erreurs (stock, DAR phytosanitaire) et une faible traçabilité. Le projet vise une application web centralisée, multi-utilisateurs et multi-exploitations.

## 2. Analyse du besoin
### Besoin fonctionnel
- Gérer plusieurs exploitations (SaaS) avec isolation stricte des données.
- Gérer parcelles, cultures, campagnes (cycle de production).
- Suivre activités, observations, traitements phytosanitaires, récoltes.
- Gérer intrants/stocks avec mouvements traçables.
- Suivre les opérations financières (recettes/dépenses).
- Fournir un tableau de bord et un rapport de synthèse par campagne.

### Besoin non fonctionnel
- Sécurité (authentification, autorisations serveur, CSRF, validation, isolation tenant).
- Fiabilité métier (transactions, verrouillage, règles DAR/stock/statuts).
- Maintenabilité (architecture Laravel en couches, services, policies, tests).
- Déploiement reproductible (Docker Compose).

## 3. Acteurs du système
| Acteur | Rôle |
|---|---|
| Admin plateforme | Supervise la plateforme, accès global. |
| Gestionnaire | Gère une exploitation : membres, parcelles, campagnes, stocks, finances, validation récoltes, prévisions. |
| Agent | Exécute les opérations terrain sur les campagnes qui lui sont affectées, selon permissions. |

## 4. Règles de gestion implémentées
- RG1 — Isolation : toute donnée métier est rattachée à `exploitation_id` ; un utilisateur ne voit que ses exploitations.
- RG2 — Rôles : `admin plateforme`, `gestionnaire`, `agent` (pivot `exploitation_user`).
- RG3 — Membres : ajout d'un utilisateur existant uniquement, pas de doublon, protection du dernier gestionnaire actif.
- RG4 — Campagne : une seule campagne `en_cours` par parcelle (garde transactionnelle + index unique MySQL).
- RG5 — DAR : le délai avant récolte est obligatoire pour un intrant phytosanitaire ; en cas de DAR manquant, le traitement est refusé.
- RG6 — Traitement : `date_recolte_autorisee = date_traitement + DAR` (jour du traitement = J0), snapshot du produit/substance/DAR.
- RG7 — Récolte : déclaration/modification/validation refusées si un traitement actif impose un DAR non respecté.
- RG8 — Workflow récolte : `en_attente` → `validee`/`rejetee` ; rejet avec motif ; resoumission possible ; correction d'une récolte validée par gestionnaire avec historique.
- RG9 — Stock : mouvements en transaction avec `lockForUpdate()`, stock négatif interdit, conversion d'unités dans la même catégorie, contre-mouvement d'annulation.
- RG10 — Prévisions : versionnées et immuables (nouvelle version), garde anti-conflit simple.
- RG11 — Finances : opérations recette/dépense séparées des mouvements de stock.
- RG12 — Traçabilité : `historique_recoltes` et `audit_logs` pour actions sensibles.

## 5. Modélisation des données
### 5.1 Démarche
La modélisation part des entités du domaine maraîcher (exploitation, parcelle, campagne, intrant, stock, traitement, récolte, finance). Le modèle est adapté au SaaS par l'ajout systématique de `exploitation_id` et de pivots d'autorisation.

### 5.2 Entités principales
- users, exploitations, exploitation_user
- parcelles, cultures, campagnes, campagne_user
- unites_mesure, intrants, stocks, mouvements_stock
- activites, observations_campagne, traitements
- recoltes, historique_recoltes, previsions_recolte
- operations_financieres, audit_logs

### 5.3 Diagramme
Voir `docs/diagramme-donnees-agrogest.drawio` (source) et `docs/SCHEMA_ER.md` (résumé). Le dictionnaire détaillé est dans `docs/phase-2/01-dictionnaire-de-donnees.md`.

### 5.4 Choix de modélisation
- Clés composites `(id, exploitation_id)` pour sécuriser les liens inter-tables dans un contexte multi-tenant.
- Snapshot des données réglementaires de traitement (produit, substance, DAR, date autorisée) pour conserver la vérité historique.
- Historique immuable des mouvements de stock et des récoltes.
- Statuts en `snake_case` (cohérence PHP/DB/API).

## 6. Architecture de l'application
### 6.1 Stack
- PHP 8.4 / Laravel 12
- MySQL 8.4
- Nginx + PHP-FPM
- Docker Compose (services `app`, `web`, `db`, `queue`)

### 6.2 Organisation
- `app/Models` : modèles Eloquent et relations.
- `app/Http/Controllers/Web` : contrôleurs UI (Blade).
- `app/Http/Controllers/Api` : contrôleurs API JSON.
- `app/Http/Requests` : validation.
- `app/Services` : logique métier (StockService, RecolteService, TraitementService, CampagneService, ExploitationService, AuditService).
- `app/Policies` : autorisations ressource.
- `app/Events/Listeners/Notifications` : alerte stock critique.
- `app/Jobs` : job de rapport (queue).
- `database/migrations|seeders|factories` : schéma et données.
- `resources/views` : interface Blade.
- `tests/Feature` : tests métier/autorisation/API.

### 6.3 Flux type (requête → réponse)
Exemple récolte : route web → middleware `auth` + `exploitation.access` → contrôleur → validation Request/service → `RecolteService` (transaction + contrôle DAR + historisation + audit) → modèle Eloquent → DB MySQL → redirection vue Blade.

## 7. Fonctionnalités réalisées
- Authentification web session ; API Sanctum.
- Profil utilisateur (modification infos + mot de passe).
- Gestion exploitations (création, détail, module navigation).
- Gestion membres (ajout utilisateur existant, rôle, statut, affectation campagne + permissions).
- Référentiels : cultures et unités de mesure (consultation/création/filtre).
- Parcelles CRUD de base + recherche/tri/pagination.
- Campagnes : création, démarrage, terminaison, règle "une en cours par parcelle" + recherche/tri/pagination.
- Activités et observations : création + filtrage/tri/pagination.
- Intrants/stocks : création intrant (photo étiquette optionnelle), mouvements stock, contre-mouvement d'annulation, alerte seuil, filtre/tri/pagination.
- Traitements phytosanitaires : enregistrement, calcul DAR, blocage DAR manquant + filtre/tri/pagination.
- Récoltes : déclaration, validation, rejet motivé, resoumission, annulation, correction gestionnaire, historique + filtres/tri/pagination.
- Prévisions : versions immuables, filtre/tri, anti-doublon.
- Finances : recettes/dépenses, synthèse, filtre/tri/pagination.
- Recherche globale (exploitations/parcelles/campagnes/intrants/récoltes).
- Notifications (liste, marquer lue/tout lire).
- Administration utilisateurs (admin plateforme).
- Dashboard : indicateurs globaux.
- Journal d'audit : consultation filtrée.
- Module personnel : **Rapport de campagne** (synthèse KPI + export CSV + génération async via Job queue).

## 8. Sécurité
- Auth Laravel (session web) + Sanctum (API).
- Middleware `exploitation.access` + contrôles d'appartenance dans contrôleurs/services.
- Policies enregistrées pour les ressources principales.
- Validation serveur via Form Requests / règles `validate()`.
- CSRF sur formulaires web.
- Requêtes Eloquent/Query Builder (paramétrage SQL).
- Échappement Blade par défaut (protection XSS).
- Upload image étiquette limité (`image`, mimes, 2 Mo), stockage disque `public`.
- Mots de passe hashés ; secrets hors Git (`.env` ignoré).

## 9. Transactions et gestion de la concurrence
- `StockService::enregistrerMouvement()` : transaction + `lockForUpdate()` sur le stock.
- `StockService::annulerMouvement()` : transaction + contre-mouvement (traçabilité).
- `RecolteService` : transactions pour déclarer/valider/rejeter/resoumettre/annuler/corriger.
- `CampagneService::demarrer()` : verrouillage parcelle + vérification unicité campagne en cours.
- `PrevisionController` : transaction + verrouillage des versions campagne.
- Contrainte DB : index unique partiel MySQL pour une seule campagne en cours par parcelle.

## 10. API
API REST JSON sous `/api` (Sanctum) :
- `GET /api/exploitations/{exploitation}/stocks`
- `POST /api/exploitations/{exploitation}/mouvements-stock`
- `GET /api/exploitations/{exploitation}/recoltes`
- `POST /api/exploitations/{exploitation}/recoltes`
- `GET /api/user`

Les endpoints vérifient l'authentification et l'appartenance à l'exploitation (isolation tenant).

## 11. Tests réalisés
Exécution : `docker compose exec app php artisan test` (11 tests, 16 assertions au moment du rapport).

| Test | Objectif |
|---|---|
| `RecolteDarTest` | Bloque une récolte avant DAR ; autorise après DAR. |
| `StockServiceTest` | Décrémente le stock, historise, bloque stock insuffisant. |
| `ApiAuthorizationTest` | Refuse accès API inter-exploitation (403). |
| `AuthorizationRulesTest` | Ajout membre existant, refus doublon, refus retrait dernier gestionnaire, permissions agent par campagne, refus traitement DAR manquant. |

Limite : pas de test de concurrence multi-process réel, ni couverture bout-en-bout complète de tous les écrans.

## 12. Difficultés rencontrées
- Cohérence multi-tenant sur toutes les relations (risque d'IDOR inter-exploitation).
- Règle DAR : éviter les valeurs par défaut dangereuses (0) et conserver les snapshots.
- Workflow récolte avec historique sans supprimer les données.
- Gestion stock atomique (concurrence, unité, stock négatif).
- Environnement Docker/permissions (écriture `.env`/storage link).

## 14. Solutions apportées
- `exploitation_id` généralisé + contrôles middleware/services/policies (web + API).
- Service DAR/traitement avec refus explicite si DAR manquant.
- Service récolte transactionnel + table `historique_recoltes`.
- Service stock transactionnel + `lockForUpdate()` + contre-mouvement.
- Index unique conditionnel MySQL pour campagne en cours.
- UI redesignée (Blade/CSS) + filtres/tri/pagination/recherche globale.

## 15. Limites
- API encore partielle (stocks/récoltes/parcelles/campagnes) ; autres modules surtout via UI web.
- Tests automatisés couvrent les règles critiques mais pas toute la matrice (concurrence multi-process réelle, UI navigateur, tous workflows).
- Audit log branché sur actions principales (pas chaque lecture/export).
- Rapport de campagne basé sur opérations financières (pas de coût unitaire sur mouvements stock).
- Module météo/IoT non implémenté (hors périmètre).

## 16. Perspectives
- Compléter l'API REST (traitements, finances, prévisions, membres, etc.) avec politiques dédiées.
- Ajouter tests de concurrence (process parallèles) et tests navigateur E2E.
- Ajouter exports PDF/Excel avancés et tableaux de bord par période.
- Ajouter coûts unitaires intrants et calcul de marge analytique.
- Renforcer audit (lecture sensible, exports, changements de rôles détaillés).
- Déploiement CI/CD et monitoring.

## Annexes (à inclure à l'export)
- Diagramme de données (`docs/diagramme-donnees-agrogest.drawio`).
- Dictionnaire de données (`docs/phase-2/01-dictionnaire-de-donnees.md`).
- Captures d'écran (dashboard, stocks, traitement DAR, récolte, rapport campagne).
- Extraits de code clés (services Stock/Recolte/Traitement).
