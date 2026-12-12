FROM composer:2 AS composer

FROM php:8.4-fpm AS application
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY . .
RUN install -d -o www-data -g www-data /app/vendor /tmp/bscan-composer-cache \
    && chown -R www-data:www-data bootstrap/cache storage
USER www-data
RUN COMPOSER_CACHE_DIR=/tmp/bscan-composer-cache composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
USER root

FROM caddy:2 AS gateway
COPY --from=application /app/public /app/public
COPY deploy/oracle/Caddyfile /etc/caddy/Caddyfile
