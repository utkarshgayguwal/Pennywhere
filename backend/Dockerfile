# One image for the API, the worker that reads statements, and the migrations.

FROM php:8.4-fpm-trixie@sha256:5361cdab417e1b2b01e23634a5e093b12ad3a8c1fbcac4ee9e0e954fad2ba5d7 AS base
# qpdf and pdftotext (in poppler-utils) read the statements.
RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends poppler-utils qpdf \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" bcmath opcache pcntl pdo_mysql
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
WORKDIR /app

FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer

# For "docker compose up". The code is not in this image: it comes from your folder.
FROM base AS dev
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer
# A new volume takes over this owner, so the app can write to it without being root.
RUN mkdir vendor && chown 1000:1000 vendor

FROM dev AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

FROM base AS production
COPY docker/production.ini /usr/local/etc/php/conf.d/production.ini
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --from=vendor /app /app
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
USER www-data
ENTRYPOINT ["/app/docker/start.sh"]
CMD ["php-fpm"]
HEALTHCHECK --interval=10s --timeout=3s --start-period=20s CMD ["php", "-r", "exit(@fsockopen('127.0.0.1', 9000) ? 0 : 1);"]
