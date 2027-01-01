# shellcheck shell=bash
# Shared by the scripts in this folder. They run on the server, or inside GitHub for the rehearsal.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

say() { echo "[$(date +%H:%M:%S)] $*"; }
fail() { say "$*" >&2; exit 1; }

[ -f .env ] || fail "There is no .env here yet. Run init.sh first."
set -a
# shellcheck disable=SC1091
. ./.env
set +a

other() { [ "$1" = blue ] && echo green || echo blue; }
port_of() { [ "$1" = blue ] && echo "${BLUE_PORT:-8181}" || echo "${GREEN_PORT:-8182}"; }
live_slot() { cat state/live 2>/dev/null || true; }

base() { docker compose --progress quiet --env-file .env "$@"; }

# Usage: slot blue up -d
slot() {
    local name=$1
    shift
    SLOT=$name docker compose --progress quiet --env-file .env --env-file "state/$name.env" -f compose.slot.yaml "$@"
}

reload_edge() {
    base exec -T edge caddy reload --config /etc/caddy/Caddyfile 2>/dev/null
}

# Everyone gets this version.
send_all_to() {
    mkdir -p state/traffic
    echo "reverse_proxy web-$1:8080" >state/traffic/new
    mv state/traffic/new state/traffic/live.caddy
}

# One new visitor in ten gets the second version. A cookie keeps each visitor on the version they got first, because
# the page of one version can't use the files of the other. The name of the cookie changes with each release.
send_a_tenth_to() {
    local old=$1 new=$2 cookie=$3
    cat >state/traffic/new <<CADDY
@new header_regexp Cookie "(^|; )$cookie=web-$new(;|\$)"
@old header_regexp Cookie "(^|; )$cookie=web-$old(;|\$)"
handle @new {
	reverse_proxy web-$new:8080
}
handle @old {
	reverse_proxy web-$old:8080
}
handle {
	reverse_proxy web-$old:8080 web-$new:8080 {
		lb_policy weighted_round_robin 9 1
		header_down +Set-Cookie "$cookie={rp.upstream.host}; Path=/; Max-Age=3600; HttpOnly; SameSite=Lax"
	}
}
CADDY
    mv state/traffic/new state/traffic/live.caddy
}

only_one_at_a_time() {
    mkdir -p state
    exec 9>state/lock
    flock -n 9 || fail "Another release is running."
}
