#!/bin/sh
# Prepares an empty SQLite database with sample books, then starts Apache.
set -e

export PORT="${PORT:-8080}"
export APP_SECRET="${APP_SECRET:-$(php -r 'echo bin2hex(random_bytes(16));')}"
export JWT_PASSPHRASE="${JWT_PASSPHRASE:-$(php -r 'echo bin2hex(random_bytes(16));')}"

php bin/console lexik:jwt:generate-keypair --skip-if-exists
if [ ! -f var/demo.db ]; then
    php bin/console doctrine:schema:create --no-interaction
    php bin/console app:demo:load
fi

chown -R www-data:www-data var public/media config/jwt
exec apache2-foreground
