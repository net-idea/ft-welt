#!/usr/bin/env bash

# php-cs-fixer.sh — run PHP CS Fixer using the project's installed binary
# (./vendor/bin/php-cs-fixer), which is the same one pipeline.sh uses. The
# default action is to apply fixes; pass --check to validate without writing.
#
# Usage:
#   ./php-cs-fixer.sh            # fix all issues
#   ./php-cs-fixer.sh --check    # check only (no writes); same as pipeline

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT_DIR"

BIN="$ROOT_DIR/vendor/bin/php-cs-fixer"
CONFIG="$ROOT_DIR/.php-cs-fixer.dist.php"

if [ ! -x "$BIN" ]; then
  echo "✗ $BIN not found. Run 'composer install' first." >&2
  exit 1
fi

if [ ! -f "$CONFIG" ]; then
  echo "✗ $CONFIG not found." >&2
  exit 1
fi

ACTION="fix"

for arg in "$@"; do
  case "$arg" in
    --check) ACTION="check" ;;
    --fix)   ACTION="fix" ;;
    -h|--help)
      echo "Usage: $0 [--check|--fix]"
      echo "  --check  validate only (matches pipeline.sh)"
      echo "  --fix    apply fixes (default)"
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      exit 2
      ;;
  esac
done

php "$BIN" "$ACTION" -n --config="$CONFIG"
