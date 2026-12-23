#!/usr/bin/env bash
#
# Runs the acceptance tests of one CI job in several processes: a scenario keeps a single core busy.
# Every process has its own copy of the checkout, because each scenario empties tests/_run, and its own Psalm cache.
#
# Usage: bin/ci/run-acceptance-tests.sh <job> <jobs> <processes> <codecept run arguments...>

set -euo pipefail

job="$1"
jobs="$2"
processes="$3"
shift 3

directory="$(mktemp -d)"
shards=$((jobs * processes))
pids=()

for ((process = 1; process <= processes; process++)); do
    # Codeception gives consecutive features to a shard: spread the slow ones, which are next to each other, over the jobs
    shard=$(((process - 1) * jobs + job))
    cp -R . "$directory/$process"
    (
        cd "$directory/$process"
        XDG_CACHE_HOME="$directory/cache-$process" vendor/bin/codecept run "$@" --shard "$shard/$shards"
    ) > "$directory/$process.log" 2>&1 &
    pids+=("$!")
done

status=0
for ((process = 1; process <= processes; process++)); do
    shard=$(((process - 1) * jobs + job))
    if wait "${pids[process - 1]}"; then
        echo "::group::Shard $shard/$shards passed"
        cat "$directory/$process.log"
        echo "::endgroup::"
    else
        status=1
        cat "$directory/$process.log"
        echo "::error::Shard $shard/$shards failed"
    fi
done

exit "$status"
