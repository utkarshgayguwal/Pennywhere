#!/usr/bin/env bash
# Plays a whole release on this computer, with a throw-away copy and made-up data:
#   rehearse.sh <old api> <old web> <new api> <new web>
# 1. The old version goes online. 2. The new one replaces it. 3. Broken versions must be sent back. 4. A release is cut off.
# 5. Going back by hand.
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

# New visitors, one after the other, who never saw the site before. Every third one only opens the site.
start_visitors() {
    : >"$work/visits"
    paths=(user budgets budgets)
    for ((n = 0; ; n++)); do
        curl -s -m 5 -o /dev/null -w '%{http_code}\n' -H 'Accept: application/json' "$site/api/${paths[n % 3]}" >>"$work/visits" || true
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

# Usage: must_be_sent_back <kind> <api image> <web image> <text that says why>
must_be_sent_back() {
    docker build -q --target "$1" --build-arg "API_IMAGE=$new_api" --build-arg "WEB_IMAGE=$new_web" -t "pennywhere-broken:$1" -f "$here/broken.Dockerfile" "$here" >/dev/null
    start_visitors
    if "$work/release.sh" "$2" "$3" 2>&1 | tee "$work/output"; then stop "the broken version went online"; fi
    stop_visitors
    # It has to be stopped by what is wrong with it, not by something else.
    grep -q "$4" "$work/output" || stop "the release was stopped for another reason"
    [ "$(live)" = green ] || stop "the good version is no longer live"
    "$work/smoke.sh" "$site" || stop "the site does not work after going back"
    # Only one visitor in ten may have met the broken version.
    [ $((failed * 100)) -le $((visits * 12)) ] || stop "too many visitors saw the broken version"
}

title "3a. A version that fails now and then is sent back"
must_be_sent_back sometimes "$new_api" pennywhere-broken:sometimes "More than 1% failed"

title "3b. A version that only fails on a page we don't ask for is sent back"
must_be_sent_back one-page "$new_api" pennywhere-broken:one-page "Visitors got errors"

title "3c. A version whose worker does nothing is sent back"
must_be_sent_back worker pennywhere-broken:worker "$new_web" "worker of the new version"
[ "$failed" = 0 ] || stop "visitors saw a version that had not passed its first test"

title "3d. A version that renames a column is refused, before anything changes"
must_be_sent_back database pennywhere-broken:database "$new_web" "budgets.amount is removed"
[ "$failed" = 0 ] || stop "visitors saw errors while the database was checked"

title "4. The connection is lost in the middle of a release"
CANARY_SECONDS=60 "$work/release.sh" "$new_api" "$new_web" >"$work/output" 2>&1 &
release=$!
for _ in $(seq 90); do grep -q "visitor in ten" "$work/output" && break; sleep 1; done
grep -q weighted "$work/state/traffic/live.caddy" || stop "the visitors were never split"
kill -HUP "$release"
if wait "$release"; then stop "the interrupted release went on"; fi
cat "$work/output"
[ "$(cat "$work/state/traffic/live.caddy")" = "reverse_proxy web-green:8080" ] || stop "some visitors still get the unfinished release"
[ "$(live)" = green ] || stop "the good version is no longer live"

title "5. Going back by hand"
export CANARY_SECONDS=3 CANARY_REQUESTS=80
"$work/release.sh" "$old_api" "$old_web"
start_visitors
"$work/rollback.sh"
sleep 1
stop_visitors
[ "$(live)" = green ] || stop "going back did not work"
[ "$failed" = 0 ] || stop "visitors saw errors while going back"

title "The rehearsal went as planned"
