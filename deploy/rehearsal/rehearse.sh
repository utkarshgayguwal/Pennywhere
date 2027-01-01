#!/usr/bin/env bash
# Plays a whole release on this computer, with a throw-away copy and made-up data:
#   rehearse.sh <old api> <old web> <new api> <new web>
# 1. The old version goes online. 2. The new one replaces it. 3. A broken one must be sent back. 4. Going back by hand.
set -euo pipefail

old_api=$1 old_web=$2 new_api=$3 new_web=$4
here=$(cd "$(dirname "$0")" && pwd)
work=$(mktemp -d)
export STACK=pennywhere-rehearsal BLUE_PORT=${BLUE_PORT:-8191} GREEN_PORT=${GREEN_PORT:-8192}
export CANARY_SECONDS=${CANARY_SECONDS:-15} CANARY_REQUESTS=${CANARY_REQUESTS:-200}
site=http://localhost:${HTTP_PORT:-8090}

visitor=
clean_up() {
    [ -z "$visitor" ] || kill "$visitor" 2>/dev/null || true
    if [ -n "${KEEP:-}" ]; then
        echo "Still running at $site, from $work"
        return
    fi
    for slot in blue green; do docker compose -p "$STACK-$slot" down -v -t 1 >/dev/null 2>&1 || true; done
    docker compose -p "$STACK" down -v -t 1 >/dev/null 2>&1 || true
    rm -rf "$work"
}
trap clean_up EXIT

title() { printf '\n== %s\n' "$*"; }
stop() { echo "REHEARSAL FAILED: $*" >&2; exit 1; }
live() { cat "$work/state/live"; }

# New visitors, one after the other, who never saw the site before.
start_visitors() {
    : >"$work/visits"
    while true; do
        curl -s -m 5 -o /dev/null -w '%{http_code}\n' -H 'Accept: application/json' "$site/api/user" >>"$work/visits" || true
        sleep 0.1
    done &
    visitor=$!
}
# Anything else than "please sign in" is a failure here.
stop_visitors() {
    kill "$visitor"; wait "$visitor" 2>/dev/null || true; visitor=
    visits=$(wc -l <"$work/visits")
    failed=$(grep -vc '^401$' "$work/visits" || true)
    echo "Visitors meanwhile: $visits, of whom $failed saw an error."
}

# Without the settings of a real server: with those, this would release to real visitors.
tar -C "$here/.." --exclude=./.env --exclude=./app.env --exclude=./state --exclude=./backups -cf - . | tar -C "$work" -xf -
"$work/init.sh" "$site"
grep -qx "STACK=$STACK" "$work/.env" || stop "this would not use a throw-away copy"

title "1. The old version goes online"
"$work/release.sh" "$old_api" "$old_web"
[ "$(live)" = blue ] || stop "the old version is not live"

title "2. The new version replaces it"
start_visitors
"$work/release.sh" "$new_api" "$new_web"
stop_visitors
[ "$(live)" = green ] || stop "the new version is not live"
[ "$failed" = 0 ] || stop "visitors saw errors during a good release"

if [ -n "${WITH_BROWSER:-}" ]; then
    title "   A browser registers, imports a made-up statement and finds the payments"
    project=$(cd "$here/../.." && pwd)
    docker run --rm --entrypoint php -v "$project/backend/tests/Support:/support:ro" -v "$project/frontend/e2e:/e2e:ro" "$new_api" /e2e/statement.php >"$work/statement.pdf"
    (cd "$project/frontend" && SITE_URL=$site STATEMENT=$work/statement.pdf npm run test:browser) || stop "the browser test failed"
fi

title "3. A broken version is sent back"
docker build -q --build-arg "WEB_IMAGE=$new_web" -t pennywhere-broken:rehearsal -f "$here/broken.Dockerfile" "$here" >/dev/null
start_visitors
if "$work/release.sh" "$new_api" pennywhere-broken:rehearsal 2>&1 | tee "$work/output"; then stop "the broken version went online"; fi
# It has to be stopped by the errors that visitors saw, not by something else.
grep -q "More than 1% failed" "$work/output" || stop "the release was stopped for another reason"
stop_visitors
[ "$(live)" = green ] || stop "the good version is no longer live"
"$work/smoke.sh" "$site" || stop "the site does not work after going back"
# One in ten gets the broken version, and about one in four of those requests fails.
[ $((failed * 100)) -le $((visits * 10)) ] || stop "too many visitors saw the broken version"

title "4. Going back by hand"
export CANARY_SECONDS=3 CANARY_REQUESTS=80
"$work/release.sh" "$old_api" "$old_web"
start_visitors
"$work/rollback.sh"
sleep 1
stop_visitors
[ "$(live)" = green ] || stop "going back did not work"
[ "$failed" = 0 ] || stop "visitors saw errors while going back"

title "The rehearsal went as planned"
