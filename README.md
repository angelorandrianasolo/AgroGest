# AgroGest

Application web SaaS de gestion d'exploitation maraîchère (projet Laravel - Licence 3 SIO).

## Stack

- PHP / Laravel
- MySQL 8
- Nginx
- Docker Compose

## Démarrage rapide (Docker)

1. Copier l'environnement :

```bash
cp .env.example .env
```

2. Lancer les conteneurs :

```bash
docker compose up -d --build
```

3. Installer les dépendances et générer la clé (si nécessaire) :

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
```

4. Lancer les migrations :

```bash
docker compose exec app php artisan migrate
```

5. Accéder à l'application : http://localhost:8080

## Commandes utiles

```bash
docker compose up -d --build      # construire et démarrer
docker compose down               # arrêter
docker compose logs -f            # logs
docker compose exec app bash      # shell conteneur app
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan test
docker compose exec db mysql -u agrogest -pagrogest agrogest
```

## Documentation de conception

Les documents de phase 2 sont dans `docs/phase-2/`.
