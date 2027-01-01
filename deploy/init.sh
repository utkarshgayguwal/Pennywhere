#!/usr/bin/env bash
# Prepares a server once: init.sh https://app.example.com
# The passwords are made here and never leave the server. Running it again changes nothing.
set -euo pipefail
cd "$(dirname "$0")"
umask 077

url=${1:?"Usage: init.sh https://the-address-of-the-site"}
[ -f .env ] && { echo "Already prepared."; exit 0; }

# An address copied from a browser ends in "/".
url=${url%/}
[[ $url =~ ^(https?)://([A-Za-z0-9.-]+)(:([0-9]+))?$ ]] || { echo "This is not an address like https://app.example.com: $url" >&2; exit 1; }
name=${BASH_REMATCH[2]} port=${BASH_REMATCH[4]}
host=${url#*://}
password=$(openssl rand -hex 24)

# IPv4 only: Docker hides the address of IPv6 visitors, and then they would all share one limit for signing in.
# LISTEN_ON chooses one address of this computer, so that two copies of the app can each have their own.
[ "$name" = localhost ] && from=127.0.0.1 || from=${LISTEN_ON:-0.0.0.0}
if [ "${BASH_REMATCH[1]}" = https ]; then
    secure=true http=$from:80:80 https=$from:${port:-443}:${port:-443}
else
    # Nobody uses the https port then, so Docker may pick any free one, for this computer only.
    secure=false http=$from:${port:-80}:${port:-80} https=127.0.0.1::443
fi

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

# "array" throws every email away. To send them, write smtp here and fill in the rest. Put the password in single quotes.
MAIL_MAILER=array
#MAIL_HOST=
#MAIL_PORT=587
#MAIL_USERNAME=
#MAIL_PASSWORD=''
#MAIL_FROM_ADDRESS=
#MAIL_FROM_NAME=Pennywhere
ENV

# Not "pennywhere": that is the name of the copy for daily work, and the two would share a database.
cat >.env <<ENV
STACK=${STACK:-pennywhere-live}
SITE_URL=$url
DB_PASSWORD=$password
HTTP_PORTS=$http
HTTPS_PORTS=$https
LISTEN_ON=$from
BLUE_PORT=${BLUE_PORT:-8181}
GREEN_PORT=${GREEN_PORT:-8182}
ENV

echo "Prepared for $url."
echo "Emails are NOT sent yet, so nobody can reset a password. Fill in the MAIL_ lines in deploy/app.env."
