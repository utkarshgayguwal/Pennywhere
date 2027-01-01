#!/usr/bin/env bash
# Puts a new version online next to the old one, and goes back by itself when it misbehaves:
#   release.sh <api image> <web image>
. "$(dirname "$0")/lib.sh"

api_image=${1:?"Usage: release.sh <api image> <web image>"}
web_image=${2:?"Usage: release.sh <api image> <web image>"}
canary_seconds=${CANARY_SECONDS:-300}
requests=${CANARY_REQUESTS:-300}
slowest_allowed=${CANARY_SLOWEST:-1.5}

only_one_at_a_time
old=$(live_slot)
new=$(other "${old:-green}")
say "Live now: ${old:-nothing}. The new version becomes $new."

printf 'API_IMAGE=%s\nWEB_IMAGE=%s\n' "$api_image" "$web_image" >"state/$new.env"
slot "$new" pull -q --policy missing

[ -n "$old" ] || send_all_to "$new"
base up -d --wait

if [ -n "$old" ]; then
    say "Saving a copy of the database."
    mkdir -p backups
    copy="backups/$(date +%Y%m%d-%H%M%S).sql.gz"
    (umask 077; base exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --protocol=tcp -h 127.0.0.1 --no-tablespaces --single-transaction -upennywhere pennywhere' | gzip >"$copy")
    # The newest five are enough.
    find backups -name '*.sql.gz' | sort -r | tail -n +6 | xargs -r rm --
fi

say "Adding new tables and columns."
slot "$new" run --rm -T api php artisan migrate --seed --force --quiet

if [ -n "$old" ]; then
    # Going back is only safe while the old version still works with the new tables.
    ./smoke.sh "http://127.0.0.1:$(port_of "$old")" || fail "The old version no longer works after the migration. Visitors still get it. The copy from before is $copy."
fi

give_up() {
    say "$1"
    if [ -n "$old" ]; then
        send_all_to "$old"
        reload_edge
        say "Everyone is back on $old."
        retire "$new"
        rm "state/$new.env"
    fi
    fail "The release was stopped."
}

# Finishes the jobs that this version made, then stops it.
retire() {
    SLOT=$1 timeout 120 docker compose --progress quiet --env-file .env --env-file "state/$1.env" -f compose.slot.yaml exec -T worker php artisan queue:work --stop-when-empty --tries=1 --timeout=80 >/dev/null 2>&1 || say "Some jobs of $1 are unfinished."
    slot "$1" down
}

slot "$new" up -d --wait --force-recreate || give_up "The new version did not start."
direct="http://127.0.0.1:$(port_of "$new")"
for _ in $(seq 20); do curl -sf -o /dev/null "$direct/up" && break; sleep 1; done
./smoke.sh "$direct" || give_up "The new version failed its first test. No visitor saw it."
say "$new passed its first test."

if [ -n "$old" ]; then
    cookie="release_$(date +%s)"
    started=$(date -u +%Y-%m-%dT%H:%M:%SZ)
    send_a_tenth_to "$old" "$new" "$cookie"
    reload_edge || give_up "The traffic could not be split."
    say "One new visitor in ten gets $new, for $canary_seconds seconds."

    # Our own requests go in through the front door, because few real visitors may come by.
    paths=(/ /up /api/user /sanctum/csrf-cookie)
    unanswered=0
    pause=$(awk -v s="$canary_seconds" -v n="$requests" 'BEGIN { print s / n }')
    for number in $(seq "$requests"); do
        status=$(curl -sk -m 10 -o /dev/null -w '%{http_code}' --connect-to "::127.0.0.1:" -H 'Accept: application/json' -b "$cookie=web-$new" "$SITE_URL${paths[number % 4]}") || true
        case $status in 000 | 5*) unanswered=$((unanswered + 1)) ;; esac
        # No need to wait for the end when it is clearly broken.
        [ "$unanswered" -le $((requests / 20)) ] || break
        sleep "$pause"
    done

    # The log has our requests and those of real visitors: time, status, method, path, seconds.
    result=$(slot "$new" logs web --no-log-prefix --since "$started" | awk -v limit="$slowest_allowed" '
        $2 ~ /^[1-5][0-9][0-9]$/ { n++; if ($2 >= 500) bad++; if ($NF > limit) slow++ }
        END { printf "%d %d %d", n, bad, slow }')
    read -r seen bad slow <<<"$result"
    say "$new answered $seen requests: $bad errors, $slow slower than $slowest_allowed s. We got no proper answer $unanswered times."
    [ $((unanswered * 100)) -le "$requests" ] || give_up "More than 1% failed."
    [ "$seen" -ge 50 ] || give_up "Too few requests to judge."
    [ $((bad * 100)) -le "$seen" ] || give_up "More than 1% failed."
    [ $((slow * 100)) -le $((seen * 5)) ] || give_up "More than 5% were too slow."
fi

send_all_to "$new"
reload_edge || give_up "The traffic could not be switched."
echo "$new" >state/live
say "Everyone gets $new.${old:+ $old stays ready, in case you want to go back.}"
