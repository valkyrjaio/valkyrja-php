#!/usr/bin/env bash
#
# This file is part of the Valkyrja Framework package.
#
# Copyright (c) 2016-present Melech Mizrachi
#
# Released under the MIT License. See LICENSE.md for details.
#
# ---------------------------------------------------------------------------
# The whole test suite in four processes, one for each core of a GitHub runner.
#
# Each process runs one group of test directories in a random order. The last
# group takes every directory that no other group names, so a new component runs
# without a change here. Each process has its own storage directory and cache.
#
# The coverage mode merges the line coverage of the groups with phpcov, and it
# writes the reports that `phpunit.xml.dist` names. It writes no HTML report when
# CI is set, because nobody reads it there.
#
# Warning: a group reads the whole of `src` once for its coverage, which takes
# several seconds. More groups than cores are slower for that reason.
#
# Usage:
#   ./parallel-tests.sh            Run the tests.
#   ./parallel-tests.sh coverage   Run the tests, and write the coverage reports.
# ---------------------------------------------------------------------------
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

ALL_TESTS="../../../tests"
TESTS="$ALL_TESTS/Tests"
BUILD="build/parallel"
MODE="${1:-check}"

case "$MODE" in
    check | coverage) ;;
    *)
        echo "Usage: $0 [coverage]" >&2
        exit 2
        ;;
esac

# The slowest directories, spread so that the groups end at about the same time
GROUPS_OF_TESTS=(
    "$TESTS/Unit/Http $TESTS/Unit/Cli $TESTS/Unit/Orm $TESTS/Unit/Session"
    "$TESTS/Functional $TESTS/Unit/Filesystem $TESTS/Unit/Queue"
    "$TESTS/Unit/Auth $TESTS/Unit/Application"
)

count_tests() {
    find "$@" -name '*Test.php' | wc -l | tr -d ' '
}

# Print each directory with tests that no group names.
list_other_directories() {
    local directory

    for directory in "$TESTS"/Unit/* "$TESTS"/*; do
        if [[ ! -d "$directory" || "$directory" == "$TESTS/Unit" ]]; then
            continue
        fi

        if [[ " ${GROUPS_OF_TESTS[*]} " != *" $directory "* && "$(count_tests "$directory")" -gt 0 ]]; then
            echo "$directory"
        fi
    done
}

run_group() {
    local group="$1"
    local storage="$BUILD/storage/$group"
    local options=(--no-coverage)
    local xdebug_mode='off'
    local directories

    shift
    read -r -a directories <<< "$*"

    if [[ "$MODE" == 'coverage' ]]; then
        options=(--coverage-php "$BUILD/cov/$group.cov")
        xdebug_mode='coverage'
    fi

    mkdir -p "$storage"
    cp -R ../../../tests/storage/. "$storage/"

    # `phpunit.path-coverage.xml.dist` names no report, and the groups must not write the same one
    # With `exec`, the process id of the group is the one of PHP, so the trap below stops PHP
    VALKYRJA_TEST_STORAGE_PATH="../.github/ci/phpunit/$storage" \
        exec php -d xdebug.mode="$xdebug_mode" -d memory_limit=-1 vendor/bin/phpunit \
        -c phpunit.path-coverage.xml.dist --random-order "${options[@]}" \
        --cache-directory "$BUILD/cache/$group" --no-progress --display-all-issues \
        "${directories[@]}" > "$BUILD/logs/$group.log" 2>&1
}

merge_coverage() {
    local reports=(
        --clover build/logs/clover.xml
        --php build/cov/coverage.cov
        --text "$BUILD/coverage.txt"
    )

    if [[ -z "${CI:-}" ]]; then
        reports+=(--html coverage-html)
    fi

    mkdir -p build/logs build/cov
    php -d xdebug.mode=off -d memory_limit=-1 vendor/bin/phpcov merge "${reports[@]}" "$BUILD/cov" > "$BUILD/logs/merge.log" 2>&1 || {
        cat "$BUILD/logs/merge.log"
        return 1
    }
    cat "$BUILD/coverage.txt"
}

OTHER_DIRECTORIES="$(list_other_directories | tr '\n' ' ')"

# PHPUnit runs every test when it gets no directory, so add no empty group
if [[ -n "$OTHER_DIRECTORIES" ]]; then
    GROUPS_OF_TESTS+=("$OTHER_DIRECTORIES")
fi

read -r -a GROUPED_DIRECTORIES <<< "${GROUPS_OF_TESTS[*]}"
if [[ "$(count_tests "${GROUPED_DIRECTORIES[@]}")" != "$(count_tests "$ALL_TESTS")" ]]; then
    echo "The groups do not hold each test of $ALL_TESTS once." >&2
    exit 1
fi

rm -rf "$BUILD"
mkdir -p "$BUILD/cov" "$BUILD/logs"

PIDS=()
# Ctrl-C does not reach a background process of a script, so stop each group here
trap '[[ "${#PIDS[@]}" -eq 0 ]] || kill "${PIDS[@]}" 2> /dev/null || true' EXIT
trap 'exit 130' INT TERM

for GROUP in "${!GROUPS_OF_TESTS[@]}"; do
    run_group "$GROUP" "${GROUPS_OF_TESTS[$GROUP]}" &
    PIDS+=("$!")
done

FAILED=0
for GROUP in "${!PIDS[@]}"; do
    STATUS=0
    wait "${PIDS[$GROUP]}" || STATUS=$?

    echo "== Group $GROUP, exit $STATUS: ${GROUPS_OF_TESTS[$GROUP]//$TESTS\//}"
    cat "$BUILD/logs/$GROUP.log"

    if [[ "$STATUS" -ne 0 ]]; then
        FAILED=1
    fi
done

# The groups have ended, so the trap must not signal their process ids
PIDS=()

if [[ "$MODE" == 'coverage' ]]; then
    merge_coverage || FAILED=1
fi

if [[ "$FAILED" -ne 0 ]]; then
    echo 'The tests failed. The output of each group is above.' >&2
fi

exit "$FAILED"
