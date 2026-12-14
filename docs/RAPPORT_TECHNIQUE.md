# Rapport technique — AgroGest

> Document de travail (à exporter en PDF 15–25 pages). À compléter avec les captures d’écran réelles, l’identité de l’étudiant et les annexes demandées par le cahier des charges.

## 1. Contexte du projet
AgroGest est une application web de gestion d’exploitation maraîchère conçue comme un SaaS multi-exploitations. Elle répond au besoin de centraliser les opérations terrain (parcelles, campagnes, activités, observations, traitements phytosanitaires, récoltes), la gestion des intrants/stocks, le suivi financier et la prise de décision (prévisions, rapport de campagne, tableau de bord). Le projet vise aussi la conformité aux bonnes pratiques : traçabilité, sécurité, isolation des données par exploitation et déploiement reproductible avec Docker.

## 2. Analyse du besoin
### Besoin fonctionnel
- Gérer plusieurs exploitations (multi-tenant) et leurs membres.
- Structurer la production : parcelles/unités → campagnes/saisons → activités/observations.
- Sécuriser la conformité phytosanitaire : traitements avec délai avant récolte (DAR) bloquant.
- Tracer les récoltes : déclaration, validation/rejet, historique, non-modification après validation.
- Gérer intrants/stocks avec mouvements traçables et anti-stock négatif.
- Planifier (prévisions versionnées) et piloter (finances, dashboard, rapport).
- Étendre au maraîchage : variétés, planning/rappels, surveillance sanitaire, irrigation, fertilisation, matériel/carburant, clients/fournisseurs, ventes/BL/factures, lots/traçabilité, assolements/rotation.

### Besoin non fonctionnel
- Isolation stricte des données par exploitation (serveur).
- Fiabilité : transactions, verrouillage, validations.
- Sécurité : auth, CSRF, contrôle d’accès, upload sûr.
- Maintenabilité : architecture Laravel claire (MVC + services), tests.
- Déploiement reproductible : Docker Compose.

## 3. Acteurs du système
| Acteur | Rôle | Accès |
|---|---|---|
| Admin plateforme | Supervision | Accès global (administration) |
| Gestionnaire | Responsable d’exploitation | CRUD/configuration de son exploitation, validation récoltes, gestion membres/stocks/finances |
| Agent de terrain | Opérateur | Saisie sur campagnes affectées selon permissions (activités, traitements, déclarations de récolte, observations) |

## 4. Règles de gestion implémentées
- **RG-tenant** : un utilisateur n’accède qu’aux exploitations dont il est membre actif (sauf admin plateforme). Vérification serveur (middleware + contrôles).
- **RG-rôles** : gestionnaire = administration exploitation ; agent = actions autorisées sur campagnes affectées.
- **RG-permissions agent** : permissions par campagne (activités, traitements, déclaration de récolte) via pivot `campagne_user`.
- **RG-campagne unique** : une seule campagne `en_cours` par parcelle (contrôle applicatif + index unique partiel).
- **RG-DAR** : une récolte est refusée si `date_recolte < max(date_traitement + DAR)` des traitements de la campagne (contrôle à la création et à la validation).
- **RG-récolte workflow** : `en_attente` → `validee`/`rejetee` ; après validation, quantité non modifiable ; toute action historisée dans `historique_recoltes`.
- **RG-statut** : statuts en `snake_case` (enum).
- **RG-stock** : mouvements transactionnels avec `lockForUpdate()` ; aucun stock négatif ; unité compatible par catégorie ; conversion via facteur ; annulation = contre-mouvement.
- **RG-immutabilité prévision** : nouvelle version au lieu d’écraser une prévision existante.
- **RG-soft delete** : les données métier ne sont pas supprimées physiquement (SoftDeletes/archivage/désactivation) pour conserver la traçabilité.
- **RG-rotation** : avertissement si la culture suivante appartient à la même famille botanique que la précédente sur une parcelle.

## 5. Modélisation des données
### 5.1 Démarche
Le MCD privilégie la traçabilité : une récolte est rattachée à une campagne (elle-même rattachée à parcelle + culture), les traitements conservent un snapshot (produit, DAR), les mouvements de stock sont historisés, et les prévisions sont versionnées. La séparation est faite entre `historique_recoltes` (métier) et `audit_logs` (audit technique).

### 5.2 Entités principales
- **Référentiels** : users, exploitations, exploitation_user, parcelles, cultures, varietes, unites_mesure, intrants.
- **Production** : campagnes, campagne_user, activites, observations_campagne (+ photo optionnelle), traitements (snapshot + preuve photo), recoltes, historique_recoltes, previsions_recoltes.
- **Stocks** : stocks, mouvements_stock.
- **Finance** : operations_financieres.
- **Maraîchage** : taches_culturales, surveillances_sanitaires (+ photo), irrigations, fertilisations, usages_materiel, clients, fournisseurs, ventes, lots_recoltes, assolements.
- **Système** : audit_logs, notifications, jobs/cache/sessions (Laravel).

### 5.3 Diagramme
- MCD/MLD source : `docs/MCD.dbml` (dbdiagram.io).

### 5.4 Choix de modélisation
- `exploitation_id` porté par les tables métier pour filtrage/indexation et isolation.
- FK composites `(id, exploitation_id)` pour empêcher les liens inter-exploitations.
- Snapshots sur traitements pour conserver la preuve même si le référentiel intrant change.
- SoftDeletes sur les tables métier pour l’archivage sans perte d’historique.

## 6. Architecture de l'application
### 6.1 Stack
- PHP 8.4 / Laravel 13 (`laravel/framework` ^13.17) / Blade / Eloquent.
- MySQL 8.4.
- Nginx + PHP-FPM.
- Docker Compose (services `app`, `web`, `db`, `queue`).

### 6.2 Organisation
- `app/Http/Controllers/Web` : écrans Blade.
- `app/Http/Controllers/Api` : API REST JSON (Sanctum).
- `app/Http/Requests` : validations Form Request (ex. récolte, mouvement stock, vente, lot, tâche).
- `app/Models` + `app/Enums` : modèle métier et statuts.
- `app/Services` : règles transactionnelles (stock, prévision, audit, cache).
- `app/Events` / `app/Listeners` : événements métier (récolte validée, stock critique).
- `app/Notifications` / `app/Jobs` : notifications DB + job de rapport asynchrone.
- `resources/views` : UI Blade responsive avec layout unique.
- `tests/Feature` : tests de règles critiques.

### 6.3 Flux type (requête → réponse)
1. Requête HTTP → middleware (`auth`, `exploitation.access`, CSRF).
2. Validation (Form Request / `$request->validate()`).
3. Autorisation métier (rôle, appartenance exploitation, permission campagne).
4. Service/transaction (`DB::transaction`, `lockForUpdate`).
5. Écriture + historique/audit + invalidation cache.
6. Réponse Blade/redirect ou JSON.

## 7. Fonctionnalités réalisées
- Authentification inscription/connexion/déconnexion, profil (photo/avatar, téléphone, adresse), changement mot de passe.
- Multi-exploitations : création, liste, détail, membres (gestionnaire/agent), affectation agent↔campagne.
- Référentiels : parcelles, cultures, variétés (désactivation), intrants, unités.
- Campagnes : CRUD, statut, contrainte 1 campagne en cours/parcelle.
- Activités & observations : saisie, liste, photo d’observation optionnelle.
- Traitements phytosanitaires : enregistrement (photo preuve/étiquette), snapshot, DAR, calcul date récolte autorisée, non modification par UI.
- Récoltes : déclaration, validation/rejet, annulation, historique, blocage DAR.
- Stocks : entrées/sorties/ajustements/stock initial/annulation par contre-mouvement, alertes seuil.
- Prévisions : versionnées et immuables.
- Finances : dépenses/recettes, calcul solde.
- Dashboard : KPI, alertes, graphiques, activités récentes.
- Maraîchage : tâches/rappels, surveillance sanitaire (photo), irrigations, fertilisations, matériel/carburant, clients/fournisseurs, ventes/BL/factures (impression + CSV), lots (étiquette + lien vente, contrôle quantité), assolements/rotation.
- Transverse : audit log, notifications, cache dashboard versionné, API REST tenant, tests, Docker.

## 8. Sécurité
- Auth Laravel (session web) + Sanctum (API).
- CSRF sur formulaires web.
- Contrôle d’accès serveur : middleware `EnsureExploitationAccess` + vérifications rôle/permission.
- Isolation tenant : requêtes scopées par `exploitation_id` + contrôles d’appartenance + FK composites.
- Validation des entrées (Form Requests / règles `validate()`), Eloquent (requêtes paramétrées).
- Uploads : validation `image`, types mimes, taille max, stockage disque `public`.
- Mots de passe hashés (`bcrypt`/Hash).
- Pas de suppression physique des données métier (archivage/soft delete).

## 9. Transactions et gestion de la concurrence
- `StockService::enregistrerMouvement()` : `DB::transaction()` + `lockForUpdate()` sur le stock → empêche double sortie et stock négatif.
- `StockService::annulerMouvement()` : contre-mouvement transactionnel, verrouillage, traçabilité.
- `PrevisionService` : versionnement transactionnel.
- Création de campagne : transaction + verrouillage pour garantir l’unicité de la campagne en cours par parcelle.

## 10. API
- Auth : `POST /api/login`, `GET /api/me`, `POST /api/logout` (Sanctum).
- Tenant (`auth:sanctum` + `exploitation.access`) :
  - exploitations/membres/campagnes affectations ;
  - parcelles, campagnes, activités, observations, récoltes (+ workflow), stocks/mouvements, prévisions, finances ;
  - modules maraîchage : variétés, tâches (+calendrier), sanitaire, irrigations, fertilisations, matériel, clients, fournisseurs, ventes (+export CSV), lots, assolements.
- Réponses JSON normalisées (Resource/JsonResource), erreurs 401/403/404/422.

## 11. Tests réalisés
Exécution locale (Docker) : `docker compose exec -T app php artisan test` → **28 tests passés (84 assertions)**.

Tests présents (exemples) :
- `RecolteDarTest` : DAR bloquant/autorisé.
- `StockServiceTest` : décrément, blocage stock insuffisant.
- `StockAlertTest` : alerte seuil.
- `ApiAuthorizationTest` / `ApiV1Test` : auth/tenant/isolation API.
- `AuthorizationRulesTest` : membres/permissions/DAR manquant.
- `CampagneWorkflowTest`, `RecolteWorkflowTest`, `ReportAndStockCancelTest`, `MaraichageModulesTest`, `MaraichageApiEtRappelsTest`, `TraitementPreuveTest`, etc.

Les tests s’exécutent sur SQLite en mémoire (config `phpunit.xml` + `tests/bootstrap.php`) pour ne pas impacter la base MySQL de dev.

## 12. Difficultés rencontrées
- Alignement strict cahier des charges vs schéma/code existant (statuts, rôles, migrations).
- Contraintes de cohérence multi-exploitation (FK composites, scoping).
- Concurrence sur stock et unicité campagne en cours.
- Docker/permissions de fichiers et configuration Nginx/PHP-FPM.
- Cohérence UI/UX sur de nombreux modules.

## 13. Solutions apportées
- Refonte schéma métier (migrations) + enums/statuts snake_case.
- Middleware d’accès exploitation + contrôles service/contrôleur.
- Transactions + `lockForUpdate()` + contre-mouvements.
- Audit/historique séparés, événements/listeners, notifications, job rapport CSV.
- UI refondue (layout unique, composants cohérents, modales de confirmation, filtres, responsive).
- Tests feature ciblant les règles critiques.

## 14. Limites
- Pas de tests E2E navigateur ni de test de concurrence multi-process réel.
- Le rapport PDF final (captures/identité étudiant) doit être produit côté étudiant.
- Les données de démo doivent être personnalisées par l’étudiant avant rendu.
- Le job rapport génère un CSV stocké côté serveur + notification (pas de bouton de téléchargement dédié dans l’UI).

## 15. Perspectives
- Exports PDF serveur (DOMPDF) pour ventes/rapports.
- Téléchargement sécurisé des rapports générés depuis l’UI.
- Table `produits_recoltes`/stocks produits finis si besoin de stock aval.
- PWA/offline terrain, géolocalisation parcelles, météo.
- CI/CD et durcissement sécurité (rate limiting, policies plus fines).

## 16. Module personnel (valeur ajoutée)
**Rapport de campagne** (aide à la décision) : agrège, pour une campagne, les indicateurs clés (activités, traitements, récoltes validées/en attente, recettes/dépenses/solde, mouvements de stock liés). 
- Consultation web : `/exploitations/{id}/rapports`.
- Export CSV immédiat : `/exploitations/{id}/rapports/export?campagne_id=...`.
- Génération asynchrone (Job/Queue) : bouton “Générer le résumé (queue)” → crée un CSV dans `storage/app/private/rapports/` et envoie une notification base de données à l’utilisateur.

## 17. Comparaison au cahier des charges (synthèse)
| Exigence | État | Preuve / note |
|---|---|---|
| Multi-exploitation + isolation serveur | Conforme | `exploitation.access`, scoping `exploitation_id`, FK composites |
| Rôles admin/gestionnaire/agent | Conforme | enums + contrôles + pivot membre |
| Permissions agent par campagne | Conforme | `campagne_user` + checks |
| Campagnes/parcelles/activités/observations | Conforme | CRUD web/API |
| Traitements + DAR + snapshot + preuve photo | Conforme | service/contrôleur + champ photo |
| Récoltes workflow + historique + blocage après validation | Conforme | `historique_recoltes` + règles |
| Stocks transactionnels + anti-négatif + contre-mouvement | Conforme | `StockService` + `lockForUpdate` |
| 1 campagne en cours/parcelle | Conforme | règle + index unique partiel |
| Prévisions versionnées immuables | Conforme | `PrevisionService` |
| Finances séparées + dashboard | Conforme | module finances + dashboard |
| Audit log distinct | Conforme | `audit_logs` |
| Notifications/Jobs/Queue/Cache/API | Conforme | notifications DB, job rapport, queue worker, cache versionné, API v1 |
| Modules maraîchage demandés | Conforme | variétés, tâches/rappels, sanitaire, irrigation, fertilisation, matériel, clients/fournisseurs, ventes/BL/factures, lots/traçabilité, assolements |
| Docker + MySQL 8.4 | Conforme | `compose.yaml`, Nginx, queue |
| Tests automatisés | Conforme | 28 tests feature |
| Rapport PDF 15–25 pages + captures + données étudiant | À finaliser (contenu étudiant) | ce document = base à exporter avec captures/identité |

## Annexes (à inclure à l’export PDF)
- Captures d’écran : login, dashboard, campagnes, traitement/DAR, récolte validation/rejet, stocks/mouvements, rapport, ventes/lots, surveillance (photo).
- Extrait de migration (FK composite / index unique campagne en cours).
- Extrait `StockService` (transaction + lockForUpdate).
- Extrait test DAR.
- Lien dépôt Git.
