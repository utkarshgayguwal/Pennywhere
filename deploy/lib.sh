# shellcheck shell=bash
# Shared by the scripts in this folder. They run on the server, or inside GitHub for the rehearsal.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

# Goes on when nobody can read it any more, such as after a lost connection.
say() { echo "[$(date +%H:%M:%S)] $*" || true; }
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

# Waits until the version behind this port answers.
answers() {
    for _ in $(seq 20); do
        curl -sf -m 5 -o /dev/null "http://127.0.0.1:$1/up" && return 0
        sleep 1
    done
    return 1
}

# Reads SQL from the standard input.
sql() {
    # shellcheck disable=SC2016
    base exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql --protocol=tcp -h 127.0.0.1 -N -upennywhere pennywhere'
}

# Everyone gets this version.
all_to() { echo "reverse_proxy web-$1:8080"; }

# One new visitor in ten gets the second version. A cookie keeps each visitor on the version they got first, because
# the page of one version can't use the files of the other. The name of the cookie changes with each release.
a_tenth_to() {
    local old=$1 new=$2 cookie=$3
    cat <<CADDY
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
}

write_route() {
    mkdir -p state/traffic
    echo "$1" >state/traffic/new && mv state/traffic/new state/traffic/live.caddy
}

# Writes the route and tells Caddy. When Caddy refuses, the file goes back to what Caddy still does.
route() {
    local before output
    before=$(cat state/traffic/live.caddy 2>/dev/null) || true
    write_route "$1"
    output=$(base exec -T edge caddy reload --config /etc/caddy/Caddyfile 2>&1) && return 0
    say "Caddy did not take the new route: $(tail -n 2 <<<"$output")" >&2
    write_route "$before"
    return 1
}

only_one_at_a_time() {
    mkdir -p state
    exec 9>state/lock
    flock -n 9 || fail "Another release is running."
}
