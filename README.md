# AgroGest

Application web Laravel de gestion maraîchère (SaaS multi-exploitations) : parcelles, campagnes, activités/observations, traitements phytosanitaires (DAR), récoltes (déclaration/validation/rejet), stocks/intrants, prévisions versionnées, finances et tableau de bord.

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
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Application : http://localhost:8080

## Comptes de démonstration (seed)

Mot de passe commun : `password`

- `admin@agrogest.test` (admin plateforme)
- `gestionnaire@agrogest.test` (gestionnaire Ferme Andry)
- `agent@agrogest.test` (agent Ferme Andry)

## Tests

```bash
docker compose exec app php artisan test
```

Les tests couvrent notamment :
- contrôle du délai avant récolte (DAR) bloquant/autorisé (`tests/Feature/RecolteDarTest.php`)
- mouvements de stock transactionnels et blocage si stock insuffisant (`tests/Feature/StockServiceTest.php`)
- autorisation API/isolation tenant (`tests/Feature/ApiAuthorizationTest.php`)

## Règles métier implémentées (noyau)
- Multi-exploitations : isolation par `exploitation_id` + contrôle d’appartenance (middleware/policies/contrôleurs).
- Rôles : admin plateforme, gestionnaire, agent (table pivot `exploitation_user`).
- Une seule campagne `en_cours` par parcelle (contrainte DB + verrouillage transactionnel).
- Stocks : mouvements transactionnels avec `lockForUpdate()`, historisation, blocage si stock insuffisant, alerte stock critique (Event/Listener/Notification).
- Traitements phytosanitaires : snapshot produit/substance/DAR, calcul `date_recolte_autorisee`.
- Récoltes : contrôle DAR avant déclaration/validation, statuts `en_attente/validee/rejetee/corrigee`, historique des changements.
- Prévisions : versionnées par campagne.
- Finances : recettes/dépenses par exploitation/campagne, marge affichée.

## API (Sanctum)

Authentification via Sanctum (token personnel). Endpoints protégés (`auth:sanctum`) :
- `GET /api/exploitations/{exploitation}/stocks`
- `POST /api/exploitations/{exploitation}/mouvements-stock`
- `GET /api/exploitations/{exploitation}/recoltes`
- `POST /api/exploitations/{exploitation}/recoltes`

## Structure utile
- `docs/phase-2/` : audit, dictionnaire de données, MLD, schéma Eloquent, règles métier, plan d’implémentation.
- `app/Services/` : logique métier (Stock, Récolte, Traitement, Campagne, Exploitation).
- `app/Http/Controllers/Web/` : UI web.
- `app/Http/Controllers/Api/` : API JSON.

## Notes
- Ne pas versionner `.env` ni secrets.
- Les conteneurs Docker utilisent MySQL (pas PostgreSQL).
