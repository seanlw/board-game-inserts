#!/bin/bash
set -e

# Production never generates its own APP_KEY; it has to come from the deployment.
if [ -z "$APP_KEY" ]; then
  echo "ERROR: APP_KEY is not set. Generate one with 'php artisan key:generate --show'" \
       "and set it as an environment variable before deploying." >&2
  exit 1
fi

# storage/ may be a mounted volume, so recreate the folders Laravel expects.
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs
chown -R www-data:www-data storage

echo "Running database migrations..."
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan event:cache
chown -R www-data:www-data bootstrap/cache

# Refresh the insert catalog on every start. It is queued, so startup doesn't wait for BGG,
# and a failure here (e.g. a sync already queued) never stops the container from starting.
runuser -u www-data -- php artisan inserts:sync-geeklist \
  || echo "WARNING: could not queue a GeekList sync; the scheduler will retry." >&2

echo "Starting: $*"
exec "$@"
