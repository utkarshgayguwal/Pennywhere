#!/usr/bin/env bash
# Asks a running version a few questions that every version must answer: smoke.sh http://127.0.0.1:8181
set -euo pipefail

address=${1:?"Usage: smoke.sh http://address"}
answer=$(mktemp)
trap 'rm -f "$answer"' EXIT

# Usage: expect <status> <path> <text in the answer>
expect() {
    local status
    status=$(curl -s -m 10 -A pennywhere-release -o "$answer" -w '%{http_code}' -H 'Accept: application/json' "$address$2") || true
    if [ "$status" != "$1" ] || { [ -n "$3" ] && ! grep -q -- "$3" "$answer"; }; then
        echo "  failed: $2 gave $status instead of $1, or the wrong text" >&2
        exit 1
    fi
}

expect 200 / 'id="root"'
file=$(grep -oE '/assets/[^"]+\.js' "$answer" | head -1)
expect 200 "$file" .
expect 200 /up .
# These two need PHP and the database.
expect 204 /sanctum/csrf-cookie ''
expect 401 /api/user '"success":false'
