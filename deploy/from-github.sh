#!/usr/bin/env bash
# Asks AWS to run on-server.sh on our server, and waits for the answer:
#   from-github.sh <staging|production> <release|rollback> <version>
# SERVER holds what infra/aws.yaml printed. AWS only allows this one script, not any command.
set -euo pipefail

name=$1 action=$2 version=$3
value() { jq -er "$1" <<<"$SERVER"; }
instance=$(value .instance)
region=$(value .region)

id=$(aws ssm send-command --region "$region" --instance-ids "$instance" \
    --document-name "$(value ".$name.document")" --parameters "action=$action,version=$version" \
    --query Command.CommandId --output text)
echo "Asked the server to $action $name. Waiting."

status=Pending
while [[ $status =~ ^(Pending|InProgress|Delayed)$ ]]; do
    sleep 5
    # The answer is not there yet in the first seconds.
    answer=$(aws ssm get-command-invocation --region "$region" --instance-id "$instance" --command-id "$id" --output json 2>/dev/null) || continue
    status=$(jq -r .Status <<<"$answer")
done

jq -r '.StandardOutputContent, .StandardErrorContent' <<<"$answer"
echo "The server says: $status"
[ "$status" = Success ]
