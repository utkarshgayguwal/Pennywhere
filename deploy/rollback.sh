#!/usr/bin/env bash
# Sends everyone back to the version before this one. The database stays as it is.
. "$(dirname "$0")/lib.sh"

only_one_at_a_time
now=$(live_slot)
[ -n "$now" ] || fail "Nothing is live yet."
before=$(other "$now")
[ -f "state/$before.env" ] || fail "There is no version to go back to."

./smoke.sh "http://127.0.0.1:$(port_of "$before")" || fail "The version before this one is not running well. Nothing was changed."
route "$(all_to "$before")" || fail "Nothing was changed: visitors still get $now."
echo "$before" >state/live
say "Everyone is back on $before. $now keeps running."
