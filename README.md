# AgroGest

Application web Laravel de gestion maraîchère (SaaS multi-exploitations) : parcelles, campagnes, activités/observations, traitements phytosanitaires (DAR), récoltes (déclaration/validation/rejet), stocks/intrants, prévisions versionnées, finances, rapport de campagne et tableau de bord.

## Stack
- PHP 8.4 / Laravel 12
- MySQL 8.4
- Nginx
- Docker Compose

## Lancement (Docker)

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link || true
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Application : http://localhost:8080

> Si `key:generate` ne peut pas écrire dans `.env` (montage), renseigner `APP_KEY` manuellement dans `.env` puis relancer `docker compose exec app php artisan config:clear`.

### Worker queue (jobs/notifications asynchrones)

Le service `queue` est défini dans `compose.yaml` et démarre avec `docker compose up -d`.
Lancement manuel si besoin :

```bash
docker compose exec app php artisan queue:work --verbose --tries=3 --timeout=90
```

## Comptes de démonstration (seed)

Mot de passe commun : `password`

- `admin@agrogest.test` (admin plateforme)
- `gestionnaire@agrogest.test` (gestionnaire — Domaine des Rizières Vertes / Pépinière d’Antsirabe)
- `gestionnaire2@agrogest.test` (gestionnaire — Jardin de Soavina)
- `agent1@agrogest.test` (agent terrain)
- `agent2@agrogest.test` (agent terrain)
- `agent3@agrogest.test` (agent terrain)

Le seeder est **idempotent** (`firstOrCreate`/`updateOrCreate`) : il n’efface pas les données existantes.

## Tests

```bash
docker compose exec -T app php artisan test
```

Résultat actuel (local Docker) : **28 tests passés (84 assertions)**.

Tests présents (exemples) :
- contrôle DAR bloquant/autorisé (`tests/Feature/RecolteDarTest.php`)
- mouvements de stock transactionnels + stock insuffisant (`tests/Feature/StockServiceTest.php`)
- autorisation/isolation API tenant (`tests/Feature/ApiAuthorizationTest.php`)
- règles membres/permissions/DAR manquant (`tests/Feature/AuthorizationRulesTest.php`)
- campagnes, parcelles, assolements, API CRUD (`tests/Feature/*.php`)

## Règles métier implémentées
- Multi-exploitations : isolation par `exploitation_id` + contrôles d’appartenance (middleware/policies/contrôleurs/services).
- Rôles : admin plateforme, gestionnaire, agent (`exploitation_user`).
- Ajout membre : utilisateur existant uniquement, pas de doublon, protection du dernier gestionnaire actif.
- Une seule campagne `en_cours` par parcelle (contrainte DB MySQL + garde transactionnelle).
- Stocks : mouvements transactionnels avec `lockForUpdate()`, historisation, blocage stock insuffisant, conversion d’unités compatible, contre-mouvement d’annulation, alerte stock critique (Event/Listener/Notification).
- Traitements phytosanitaires : snapshot produit/substance/DAR, calcul `date_recolte_autorisee` (J0 = jour traitement), refus si DAR manquant.
- Récoltes : contrôle DAR (déclaration/modification/resoumission/validation/correction), workflow `en_attente/validee/rejetee/annulee`, historique des changements.
- Prévisions : versionnées par campagne (immuables), création de nouvelle version avec garde anti-doublon/conflit simple.
- Finances : recettes/dépenses séparées des mouvements de stock ; accès gestionnaire/admin.
- Audit : journalisation des actions sensibles (`audit_logs`).
- Module personnel : **Rapport de campagne** (synthèse indicateurs + export CSV).

## API (Sanctum)

Authentification via Sanctum (token personnel). Endpoints protégés (`auth:sanctum` + `exploitation.access`) :
- `GET /api/exploitations/{exploitation}/stocks`
- `POST /api/exploitations/{exploitation}/mouvements-stock`
- `GET /api/exploitations/{exploitation}/recoltes`
- `POST /api/exploitations/{exploitation}/recoltes`
- `GET /api/exploitations/{exploitation}/parcelles`
- `POST /api/exploitations/{exploitation}/parcelles`
- `PUT /api/exploitations/{exploitation}/parcelles/{parcelle}`
- `GET /api/exploitations/{exploitation}/campagnes`
- `POST /api/exploitations/{exploitation}/campagnes`
- `PUT /api/exploitations/{exploitation}/campagnes/{campagne}`

## Menus / modules disponibles
- Authentification (login/logout), profil utilisateur (infos + mot de passe).
- Tableau de bord, recherche globale.
- Exploitations (contexte multi-tenant).
- Parcelles, campagnes, activités, observations, traitements phytosanitaires (DAR), récoltes (workflow complet), stocks/intrants/mouvements, prévisions versionnées, finances, membres.
- Référentiels : cultures, unités de mesure.
- Notifications (stock critique / système), journal d'audit.
- Module personnel : rapport de campagne (KPI + export CSV + job queue).
- Administration : gestion des utilisateurs (admin plateforme).

## Structure utile
- `docs/phase-2/` : audit, dictionnaire de données, relations, autorisations, services, tests.
- `docs/diagramme-donnees-agrogest.drawio` : diagramme de données (source).
- `docs/SCHEMA_ER.md` : résumé ER.
- `docs/RAPPORT_TECHNIQUE.md` : rapport technique (base de rédaction/export PDF).
- `docs/AVANCEMENT_AUTONOME.md` : journal d'avancement.
- `app/Services/` : logique métier (Stock, Récolte, Traitement, Campagne, Exploitation, Audit).
- `app/Http/Controllers/Web/` : UI web.
- `app/Http/Controllers/Api/` : API JSON.

## Module personnel
**Rapport de campagne** (menu exploitation > Rapport campagne) : synthèse des indicateurs d'une campagne (activités, traitements, récoltes validées/en attente, recettes/dépenses, marge, mouvements stock) + export CSV + déclenchement d'un Job de génération asynchrone (queue) journalisé. Objectif : aider le gestionnaire à décider rapidement (clôture, coût, rendement).

## Limites connues
- API REST volontairement ciblée (stocks/mouvements, récoltes, parcelles, campagnes) avec auth Sanctum + contrôle tenant + validation JSON ; pas d'endpoints pour toutes les ressources.
- Pagination/filtres/tri ajoutés sur les listes principales ; pas de recherche/tri avancé uniforme sur chaque écran secondaire.
- Les traitements phytosanitaires sont volontairement **non modifiables** après création (traçabilité DAR/snapshot).
- Le rapport de campagne calcule la marge à partir des opérations financières (les mouvements de stock n'ont pas de prix unitaire).
- Cache dashboard léger (TTL 60s, invalidation versionnée sur mutations clés), pas de cache fin par agrégat.
- Les tests automatisés couvrent les règles critiques principales (pas tous les scénarios E2E navigateur ni concurrence multi-process réelle). Les tests s’exécutent sur SQLite en mémoire (config `phpunit.xml` + `tests/bootstrap.php`) pour ne pas impacter la base MySQL de dev.
- `audit_logs` est branché sur les actions métier sensibles (pas exhaustif sur chaque lecture/consultation).
- Les captures du rapport doivent être ajoutées par l’étudiant avant export PDF final.
- Les données de démo sont fictives/nommées (Itasy, Analamanga, Vakinankaratra) ; l’étudiant doit personnaliser noms/adresses selon sa consigne avant rendu final.

## Notes
- Ne pas versionner `.env` ni secrets.
- Ne pas utiliser de commandes destructives sur la base (`migrate:fresh`, `db:wipe`) sur un environnement contenant des données.
