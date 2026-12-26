#!/usr/bin/env bash
#
# Runs the acceptance tests of one CI job in several processes: a scenario keeps a single core busy.
# Every process has its own copy of the checkout, because each scenario empties tests/_run.
#
# Usage: bin/ci/run-acceptance-tests.sh <job> <jobs> <processes> <codecept run arguments...>

set -euo pipefail

job="$1"
jobs="$2"
processes="$3"
shift 3

directory="$(mktemp -d)"
pids=()

for ((process = 0; process < processes; process++)); do
    # Codeception gives consecutive features to a shard: spread the slow ones, which are next to each other, over the jobs
    shard="$((process * jobs + job))/$((jobs * processes))"
    cp -R . "$directory/$process"
    (cd "$directory/$process" && vendor/bin/codecept run "$@" --shard "$shard" 2>&1 | sed -u "s|^|[$shard] |") &
    pids+=("$!")
done

status=0
for pid in "${pids[@]}"; do
    wait "$pid" || status=1
done

exit "$status"
