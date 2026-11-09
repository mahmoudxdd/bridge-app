#!/bin/sh
set -eu

php bin/console doctrine:query:sql 'SELECT 1' --quiet
php bin/console doctrine:migrations:migrate --no-interaction

if [ ! -s config/jwt/private.pem ] || [ ! -s config/jwt/public.pem ]; then
    php bin/console lexik:jwt:generate-keypair --overwrite
fi

exec "$@"
