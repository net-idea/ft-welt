#!/usr/bin/env bash

# phpunit.sh — run the PHPUnit suite using the same binary pipeline.sh uses.
#
# Filters out the non-actionable "OK, but there were issues!" banner that
# can appear in PHP 8.5 / vendor deprecation notices even when every test
# passes. Any extra arguments are forwarded to phpunit (e.g. --filter, a
# specific test path).
#
# Usage:
#   ./phpunit.sh                                 # run full suite
#   ./phpunit.sh --filter testFoo                # forward args
#   ./phpunit.sh tests/Controller/SomeTest.php   # run a single file

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT_DIR"

BIN="$ROOT_DIR/vendor/bin/phpunit"

if [ ! -x "$BIN" ]; then
  echo "✗ $BIN not found. Run 'composer install' first." >&2
  exit 1
fi

# If no path/filter args are given, default to running the whole tests/ tree
# (matches pipeline.sh's `phpunit tests`).
if [ "$#" -eq 0 ]; then
  set -- tests
fi

# Use PIPESTATUS so the sed filter doesn't mask phpunit's exit code.
"$BIN" "$@" \
  | sed -e '/^OK, but there were issues!$/d' \
        -e '/^Tests: .*PHPUnit Notices: [0-9]\{1,\}\.$/d'

exit "${PIPESTATUS[0]}"
