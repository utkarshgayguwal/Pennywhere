#!/usr/bin/env bash
# Prepares a server once: init.sh https://app.example.com
# The passwords are made here and never leave the server. Running it again changes nothing.
set -euo pipefail
cd "$(dirname "$0")"
umask 077

url=${1:?"Usage: init.sh https://the-address-of-the-site"}
[ -f .env ] && { echo "Already prepared."; exit 0; }

host=${url#*://}
password=$(openssl rand -hex 24)
case $url in https://*) secure=true ;; *) secure=false ;; esac

cat >app.env <<ENV
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=$url
FRONTEND_URL=$url
SANCTUM_STATEFUL_DOMAINS=$host
SESSION_SECURE_COOKIE=$secure
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
DB_CONNECTION=mysql
DB_HOST=db
DB_DATABASE=pennywhere
DB_USERNAME=pennywhere
DB_PASSWORD=$password
MAIL_MAILER=${MAIL_MAILER:-array}
ENV

cat >.env <<ENV
STACK=${STACK:-pennywhere}
SITE_URL=$url
DB_PASSWORD=$password
HTTP_PORT=${HTTP_PORT:-80}
HTTPS_PORT=${HTTPS_PORT:-443}
BLUE_PORT=${BLUE_PORT:-8181}
GREEN_PORT=${GREEN_PORT:-8182}
ENV

echo "Prepared for $url."
