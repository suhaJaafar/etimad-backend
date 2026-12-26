#!/bin/bash
# Prepares the app from the environment given by docker-compose.yml, then starts supervisord.
set -e
cd /var/www/html

# APP_KEY: use the one from docker-compose.yml, or generate once and keep it in the storage volume.
if [ -z "$APP_KEY" ]; then
    [ -f storage/app.key ] || php artisan key:generate --show > storage/app.key
    export APP_KEY="$(cat storage/app.key)"
fi

# JWT_SECRET signs the sign-in tokens: the same, so a restart doesn't sign everyone out.
if [ -z "$JWT_SECRET" ]; then
    [ -s storage/jwt.key ] || php -r 'echo bin2hex(random_bytes(32));' > storage/jwt.key
    export JWT_SECRET="$(cat storage/jwt.key)"
fi

# Cron jobs start with an empty environment: give them the container's variables.
printenv | grep -vE '^(HOME|PATH|PWD|SHLVL|HOSTNAME|TERM|_)=' \
    | while IFS='=' read -r k v; do printf 'export %s=%q\n' "$k" "$v"; done > /etc/container.env

# The storage volume may be empty on first start.
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${APP_ENV:-local}" = "local" ]; then
    runuser -u www-data -- php artisan optimize:clear
else
    runuser -u www-data -- php artisan optimize
fi

runuser -u www-data -- php artisan migrate --force
if [ "${SEED:-false}" = "true" ]; then
    runuser -u www-data -- php artisan db:seed --force
fi

exec "$@"
