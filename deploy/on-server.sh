#!/usr/bin/env bash
# Runs on the AWS server, where staging and production live next to each other. GitHub starts it, see infra/aws.yaml:
#   on-server.sh <staging|production> <release|rollback> <version> <address of the site> <address of this computer>
set -euo pipefail

name=$1 action=$2 version=$3 site=$4 listen_on=$5
from=$(cd "$(dirname "$0")" && pwd)
home=${SERVER_HOME:-/srv}/$name
images=ghcr.io/utkarshgayguwal
export HOME=${HOME:-/root}

case $name in
    # Nobody waits behind staging, so it may be quick.
    staging) export STACK=pennywhere-staging BLUE_PORT=8281 GREEN_PORT=8282 CANARY_SECONDS=${CANARY_SECONDS:-30} CANARY_REQUESTS=100 ;;
    production) export STACK=pennywhere-live BLUE_PORT=8181 GREEN_PORT=8182 ;;
    *) echo "Unknown: $name" >&2; exit 1 ;;
esac

mkdir -p "$home"
exec 8>"$home.lock"
flock -n 8 || { echo "Another release of $name is running." >&2; exit 1; }

if [ "$action" = rollback ]; then
    [ -f "$home/rollback.sh" ] || { echo "Nothing was released on $name yet." >&2; exit 1; }
    exec "$home/rollback.sh"
fi

# Over the old files, not instead of them: Caddy only sees a change when it is still the same file.
cp -R "$from/." "$home"
cd "$home"
LISTEN_ON=$listen_on ./init.sh "$site"
grep -qx "SITE_URL=$site" .env || { echo "$name was prepared for another address. See SITE_URL in $home/.env and app.env." >&2; exit 1; }
./release.sh "$images/pennywhere-api:$version" "$images/pennywhere-web:$version"
