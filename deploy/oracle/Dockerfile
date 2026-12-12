FROM composer:2 AS composer

FROM php:8.4-fpm AS application
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --chown=www-data:www-data . .
USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
USER root

FROM caddy:2 AS gateway
COPY --from=application /app/public /app/public
COPY deploy/oracle/Caddyfile /etc/caddy/Caddyfile
