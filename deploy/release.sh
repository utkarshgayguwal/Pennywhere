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

[ -n "$old" ] || write_route "$(all_to "$new")"
base up -d --wait
# After a release that was cut off, such as by a power cut, the door may still split the visitors.
[ -z "$old" ] || route "$(all_to "$old")" || fail "Nothing was changed."
! grep -q '^MAIL_MAILER=array' app.env || say "Note: emails are thrown away. See the MAIL_ lines in app.env."

if [ -n "$old" ]; then
    say "Saving a copy of the database."
    mkdir -p backups
    copy="backups/$(date +%Y%m%d-%H%M%S).sql.gz"
    # shellcheck disable=SC2016
    (umask 077; base exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --protocol=tcp -h 127.0.0.1 --no-tablespaces --single-transaction -upennywhere pennywhere' | gzip >"$copy")
    # The newest five are enough.
    find backups -name '*.sql.gz' | sort -r | tail -n +6 | xargs -r rm --

    say "Trying the changes to the database on empty tables."
    # shellcheck disable=SC2016
    base exec -T db sh -c 'set -e
        export MYSQL_PWD="$MYSQL_PASSWORD"
        login="--protocol=tcp -h 127.0.0.1 -upennywhere"
        mysql $login -e "DROP DATABASE IF EXISTS pennywhere_trial; CREATE DATABASE pennywhere_trial"
        { mysqldump $login --no-tablespaces --no-data pennywhere && mysqldump $login --no-tablespaces pennywhere migrations; } | mysql $login pennywhere_trial'
    slot "$new" run --rm -T -e DB_DATABASE=pennywhere_trial api php artisan migrate --force --quiet || fail "The changes to the database don't work. Nothing was changed."
    # The old version keeps running on the same tables. It breaks when something it uses is gone or changed, or when it
    # has to fill in a new column that it doesn't know.
    breaking=$(sql <<'SQL'
SELECT CONCAT('  ', was.table_name, '.', was.column_name, IF(now.column_name IS NULL, ' is removed', ' is changed'))
FROM information_schema.columns was
LEFT JOIN information_schema.columns now
    ON now.table_schema = 'pennywhere_trial' AND now.table_name = was.table_name AND now.column_name = was.column_name
WHERE was.table_schema = 'pennywhere'
    AND (now.column_name IS NULL OR now.column_type <> was.column_type OR (was.is_nullable = 'YES' AND now.is_nullable = 'NO'))
UNION ALL
SELECT CONCAT('  ', now.table_name, '.', now.column_name, ' is new and may not be empty')
FROM information_schema.columns now
JOIN information_schema.tables existing ON existing.table_schema = 'pennywhere' AND existing.table_name = now.table_name
LEFT JOIN information_schema.columns was
    ON was.table_schema = 'pennywhere' AND was.table_name = now.table_name AND was.column_name = now.column_name
WHERE now.table_schema = 'pennywhere_trial' AND was.column_name IS NULL
    AND now.is_nullable = 'NO' AND now.column_default IS NULL AND now.extra = '';
SQL
    )
    if [ -n "$breaking" ]; then
        say "The old version may not work with these changes:"
        echo "$breaking"
        [ "${ALLOW_BREAKING:-}" = yes ] || fail "Nothing was changed. If no running version uses them any more, run this again with ALLOW_BREAKING=yes."
    fi
fi

say "Adding new tables and columns."
migrated=$(date -u +%Y-%m-%dT%H:%M:%SZ)
slot "$new" run --rm -T api php artisan migrate --seed --force --quiet

if [ -n "$old" ]; then
    # Going back is only safe while the old version still works with the new tables.
    ./smoke.sh "http://127.0.0.1:$(port_of "$old")" || fail "The old version no longer works after the migration. Visitors still get it. The copy from before is $copy."
fi

give_up() {
    # From here on nothing may stop it, not even a lost connection.
    trap - EXIT
    trap '' INT TERM HUP PIPE
    say "$1"
    if [ -n "$old" ]; then
        if ! route "$(all_to "$old")"; then
            # Starting Caddy again helps when it hangs. With a mistake in its settings it would take the whole site down.
            write_route "$(all_to "$old")"
            if ! { base exec -T edge caddy validate --config /etc/caddy/Caddyfile >/dev/null 2>&1 && base restart edge && answers "$(port_of "$old")"; }; then
                fail "VISITORS MAY STILL GET $new, which keeps running. Repair Caddy, then run release.sh again."
            fi
        fi
        say "Everyone is back on $old."
        retire "$new"
        rm "state/$new.env"
    fi
    fail "The release was stopped."
}

# Finishes the jobs that this version made, then stops it. No other worker looks at its queue, so the old version gets
# what is left. A statement that was half read fails there, and the user can upload it again.
retire() {
    SLOT=$1 timeout 120 docker compose --progress quiet --env-file .env --env-file "state/$1.env" -f compose.slot.yaml exec -T worker php artisan queue:work --stop-when-empty --tries=1 --timeout=80 >/dev/null 2>&1 || true
    slot "$1" down || say "$1 could not be stopped."
    local left
    left=$(sql <<<"UPDATE jobs SET queue = '$old', reserved_at = NULL WHERE queue = '$1'; SELECT ROW_COUNT();") || left="an unknown number of"
    [ "$left" = 0 ] || say "$old takes over $left unfinished jobs of $1."
}

# Whatever ends this script before the new version has proved itself, sends everyone back.
if [ -n "$old" ]; then
    trap 'give_up "The release was interrupted."' EXIT
    trap 'exit 1' INT TERM HUP
fi

slot "$new" up -d --wait --force-recreate || give_up "The new version did not start."
direct="http://127.0.0.1:$(port_of "$new")"
answers "$(port_of "$new")" || true
./smoke.sh "$direct" || give_up "The new version failed its first test. No visitor saw it."
slot "$new" exec -T api php <check-worker.php || give_up "The worker of the new version does not do its jobs. No visitor saw it."
say "$new passed its first test."

if [ -n "$old" ]; then
    cookie="release_$(date +%s)"
    started=$(date -u +%Y-%m-%dT%H:%M:%SZ)
    route "$(a_tenth_to "$old" "$new" "$cookie")" || give_up "The traffic could not be split."
    say "One new visitor in ten gets $new, for $canary_seconds seconds."

    # Our own requests go in through the front door, because few real visitors may come by.
    door=${LISTEN_ON/0.0.0.0/127.0.0.1}
    paths=(/ /up /api/user /sanctum/csrf-cookie)
    unanswered=0
    pause=$(awk -v s="$canary_seconds" -v n="$requests" 'BEGIN { print s / n }')
    for number in $(seq "$requests"); do
        status=$(curl -sk -m 10 -A pennywhere-release -o /dev/null -w '%{http_code}' --connect-to "::$door:" -H 'Accept: application/json' -b "$cookie=web-$new" "$SITE_URL${paths[number % 4]}") || true
        case $status in 000 | 5*) unanswered=$((unanswered + 1)) ;; esac
        # No need to wait for the end when it is clearly broken.
        [ "$unanswered" -le $((requests / 20)) ] || break
        sleep "$pause"
    done

    # The log has our requests and those of real visitors: time, status, who, method, path, seconds.
    result=$(slot "$new" logs web --no-log-prefix --since "$started" | awk -v limit="$slowest_allowed" '
        $2 ~ /^[1-5][0-9][0-9]$/ { n++; if ($2 >= 500) bad++; if ($NF > limit) slow++ }
        $2 ~ /^[1-5][0-9][0-9]$/ && $3 != "release" { visits++; if ($2 >= 500) hurt++ }
        END { printf "%d %d %d %d %d", n, bad, slow, visits, hurt }')
    read -r seen bad slow visits hurt <<<"$result"
    say "$new answered $seen requests: $bad errors, $slow slower than $slowest_allowed s. We got no proper answer $unanswered times."
    say "Of these, $visits were from visitors, who got $hurt errors."
    old_errors=$(slot "$old" logs web --no-log-prefix --since "$migrated" | awk '$2 ~ /^5[0-9][0-9]$/ { n++ } END { print n + 0 }')
    [ "$old_errors" = 0 ] || say "Look at $old too: it gave $old_errors errors since the new tables. The copy from before is $copy."
    [ $((unanswered * 100)) -le "$requests" ] || give_up "More than 1% failed."
    [ "$seen" -ge 50 ] || give_up "Too few requests to judge."
    # Our requests are simple and far more than those of visitors, so visitors are also judged on their own.
    { [ "$hurt" -lt 3 ] || [ $((hurt * 100)) -le "$visits" ]; } || give_up "Visitors got errors."
    [ $((bad * 100)) -le "$seen" ] || give_up "More than 1% failed."
    [ $((slow * 100)) -le $((seen * 5)) ] || give_up "More than 5% were too slow."
fi

# These two belong together, so an interruption waits.
trap '' INT TERM HUP
if [ -n "$old" ]; then route "$(all_to "$new")" || give_up "The traffic could not be switched."; fi
echo "$new" >state/live
trap - EXIT
say "Everyone gets $new.${old:+ $old stays ready, in case you want to go back.}"
