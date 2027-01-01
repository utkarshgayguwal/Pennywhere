#!/bin/sh
# Starts a production container. The settings come from its environment, so they are cached here and not in the image.
set -e

php artisan optimize --quiet

exec "$@"
