#!/usr/bin/env bash
set -e

cd /var/www/html

if [ ! -f "vendor/autoload.php" ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -f ".env" ] && [ -f ".env.example" ]; then
  cp .env.example .env
fi

if [ -f ".env" ]; then
  if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force --no-interaction || true
  fi
fi

# La disponibilité de MySQL est garantie par "depends_on: condition: service_healthy"
# dans compose.yaml ; inutile d'attendre ici (évite ~30s de délai au démarrage).

# Applique uniquement les migrations en attente (non destructif : aucune donnée n'est supprimée).
php artisan migrate --force > /dev/null 2>&1 || true

# Seed initial uniquement si la base ne contient encore aucun utilisateur (idempotent, non destructif).
USER_COUNT=$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -dc '0-9' | tail -c 32 || true)
if [ -z "$USER_COUNT" ] || [ "$USER_COUNT" = "0" ]; then
  php artisan db:seed --force > /dev/null 2>&1 || true
fi

# Démarre le processus principal (php-fpm pour l'app, queue:work pour la queue).
exec "$@"
