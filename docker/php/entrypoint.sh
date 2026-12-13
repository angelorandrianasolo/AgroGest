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

# Kill any existing PHP-FPM processes
pkill -9 php-fpm 2>/dev/null || true
sleep 1

# Wait for MySQL to be ready
for i in {1..30}; do
  if mysqladmin ping -h "db" --silent 2>/dev/null; then
    break
  fi
  sleep 1
done

# Applique uniquement les migrations en attente (non destructif : aucune donnée n'est supprimée).
php artisan migrate --force > /dev/null 2>&1 || true

# Seed initial uniquement si la base ne contient encore aucun utilisateur (idempotent, non destructif).
USER_COUNT=$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -dc '0-9' | tail -c 32)
if [ -z "$USER_COUNT" ] || [ "$USER_COUNT" = "0" ]; then
  php artisan db:seed --force > /dev/null 2>&1 || true
fi

# Wait for MySQL to fully release ports
sleep 2

# Configuration de PHP-FPM pour écouter sur le port TCP 9000 (nécessaire pour nginx)
sed -i 's/;listen = 127.0.0.1:9000/listen = 127.0.0.1:9000/' /usr/local/etc/php-fpm.d/www.conf
# Lancement de PHP-FPM
mkdir -p /var/run/php
php-fpm --fpm-config /usr/local/etc/php-fpm.conf 2>&1 &

# Attendre que PHP-FPM soit prêt
for i in {1..30}; do
  if [ -S /var/run/php/php-fpm.sock ]; then
    break
  fi
  sleep 1
done

exec "$@"