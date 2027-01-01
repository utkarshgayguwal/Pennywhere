#!/bin/sh
# Prepares the app for "docker compose up". Safe to run again: it only adds what is missing.
set -e

composer install --no-interaction --no-progress

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate
fi

php artisan migrate --seed --force
