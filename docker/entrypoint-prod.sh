#!/bin/sh
set -eu

php artisan storage:link --force
php artisan migrate --force

if [ "${SEED_DATABASE:-false}" = "true" ]; then
    php artisan db:seed --force
fi

if [ -n "${ADMIN_EMAIL:-}" ]; then
    php artisan sportmanager:bootstrap-admin
fi

exec apache2-foreground
