#!/usr/bin/env bash
#
# This file is part of the Valkyrja Framework package.
#
# Copyright (c) 2016-present Melech Mizrachi
#
# Released under the MIT License. See LICENSE.md for details.
#
# ---------------------------------------------------------------------------
# Mutation test one component.
#
# The initial test run and the mutants use only the tests of the component, so a component that
# fails or takes too long never affects another one.
#
# Usage:
#     ./run-component.sh <Component> [infection options]
#
# Environment:
#     MUTATION_BUILD    The directory for the reports and temporary files (default: ./build).
#     MUTATION_TIMEOUT  The seconds one mutant may take (default: 60).
#     THREADS           The number of parallel mutants (default: 4).
set -euo pipefail

component="${1:?Name the component to test}"
shift

infection_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "$infection_dir/../../.." && pwd)"

# The name becomes part of a path that this script deletes
if [[ ! "$component" =~ ^[A-Za-z]+$ ]]; then
  echo "$component is not the name of a component." >&2
  exit 1
fi

# Infection fails on a source directory that does not exist, and a component can be in only one
source_list=''
source_directories=''
for source in Valkyrja Gleipnir; do
  if [[ -d "$root/src/$source/$component" ]]; then
    source_list+="${source_list:+, }\"$root/src/$source/$component\""
    source_directories+="            <directory>$root/src/$source/$component</directory>"$'\n'
  fi
done

if [[ -z "$source_list" ]]; then
  echo "$component is not a component of src/Valkyrja or src/Gleipnir." >&2
  exit 1
fi

build="${MUTATION_BUILD:-$infection_dir/build}/$component"

rm -rf "$build"
mkdir -p "$build"
build="$(cd "$build" && pwd)"

directories=''
for kind in Unit Functional; do
  if [[ -d "$root/tests/Tests/$kind/$component" ]]; then
    directories+="            <directory suffix=\"Test.php\">$root/tests/Tests/$kind/$component</directory>"$'\n'
  fi
done

# A component that holds only contracts has no test, and Infection fails on an empty test suite
if [[ -z "$directories" ]]; then
  echo "$component has no tests, so there is nothing to mutate."
  exit 0
fi

# Bash 5.2 reads an unquoted `&` in a replacement as the matched text
render() {
  local content
  content="$(<"$1")"
  content=${content//@INFECTION_DIR@/"$infection_dir"}
  content=${content//@ROOT@/"$root"}
  content=${content//@BUILD@/"$build"}
  content=${content//@COMPONENT@/"$component"}
  content=${content//@TIMEOUT@/"${MUTATION_TIMEOUT:-60}"}
  content=${content//@TEST_DIRECTORIES@/"$directories"}
  content=${content//@SOURCE_LIST@/"$source_list"}
  content=${content//@SOURCE_DIRECTORIES@/"$source_directories"}
  printf '%s\n' "$content"
}

render "$infection_dir/phpunit.xml.template" > "$build/phpunit.xml"
render "$infection_dir/infection.json5.template" > "$build/infection.json5"

export MUTATION_STORAGE="$build/storage"

cd "$infection_dir"
exec php -d memory_limit=-1 vendor/bin/infection run \
  --configuration="$build/infection.json5" --threads="${THREADS:-4}" --no-progress --show-mutations=0 --only-covering-test-cases "$@"
