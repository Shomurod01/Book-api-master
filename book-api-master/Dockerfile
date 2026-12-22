# One container with Apache, PHP and SQLite: the public demo.
# For development use docker-compose.yml.
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod headers

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/demo/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    DATABASE_URL="sqlite:///%kernel.project_dir%/var/demo.db"

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction

COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && php bin/console cache:clear \
    && php bin/console assets:install public \
    && mkdir -p public/media

CMD ["sh", "docker/demo/start.sh"]
