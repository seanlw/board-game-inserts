#!/bin/bash
set -e

# --- Backend (bind-mounted at /var/www/html) ---
cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
  echo "Installing composer dependencies..."
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --ansi --force
fi

echo "Running database migrations..."
php artisan migrate --force

chown -R www-data:www-data storage bootstrap/cache

# Refresh the insert catalog on every start. It is queued, so startup doesn't wait for BGG,
# and a failure here (e.g. a sync already queued) never stops the container from starting.
runuser -u www-data -- php artisan inserts:sync-geeklist \
  || echo "WARNING: could not queue a GeekList sync; the scheduler will retry." >&2

# --- Frontend (bind-mounted at /app) ---
if [ -f /app/package.json ]; then
  cd /app
  if [ ! -d node_modules/.bin ]; then
    echo "Installing npm dependencies..."
    npm install
  fi
fi

cd /var/www/html
echo "Starting: $*"
exec "$@"
