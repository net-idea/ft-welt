#!/usr/bin/env bash

# lint.sh — run all lint/format checks aligned with pipeline.sh.
#
# By default this script applies fixes where each tool supports a fix mode
# (Prettier, PHP CS Fixer, Stylelint) and runs read-only checks for the
# rest (PHPStan, tsc, lint:twig). Pass --check to run pipeline.sh's exact
# verification stages with no writes — useful as a pre-commit guard.
#
# Usage:
#   ./lint.sh           # apply fixes where possible, verify the rest
#   ./lint.sh --check   # check-only, equivalent to pipeline.sh's lint stages
#   ./lint.sh --fix     # explicit fix mode (default)

set -uo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT_DIR"

# Color output (shared with every other shell script in this repo)
# shellcheck source=_base.sh
. "$(dirname "$0")/_base.sh"

MODE="fix"

for arg in "$@"; do
  case "$arg" in
    --check) MODE="check" ;;
    --fix)   MODE="fix" ;;
    -h|--help)
      echo "Usage: $0 [--check|--fix]"
      echo "  --check  validate only (same checks as pipeline.sh)"
      echo "  --fix    apply fixes where supported (default)"
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      exit 2
      ;;
  esac
done

FAILED=()

run_step() {
  local name="$1"; shift
  echo -e "${BLUE}▶${NC} ${name}"

  if "$@"; then
    echo -e "${GREEN}✓${NC} ${name}"
  else
    echo -e "${RED}✗${NC} ${name}"
    FAILED+=("$name")
  fi
}

# --- PHP --------------------------------------------------------------------

if [ "$MODE" = "check" ]; then
  run_step "PHP CS Fixer (check)" \
    php ./vendor/bin/php-cs-fixer check -n --config=.php-cs-fixer.dist.php
else
  run_step "PHP CS Fixer (fix)" \
    php ./vendor/bin/php-cs-fixer fix -n --config=.php-cs-fixer.dist.php
fi

run_step "PHPStan static analysis (src)" \
  php -d memory_limit=-1 ./vendor/bin/phpstan analyze src --no-progress

# --- Frontend ---------------------------------------------------------------

run_step "TypeScript type check" \
  npx tsc --noEmit

if [ "$MODE" = "check" ]; then
  run_step "Stylelint (check)" \
    npx stylelint 'assets/**/*.{css,scss}'
else
  run_step "Stylelint (fix)" \
    npx stylelint 'assets/**/*.{css,scss}' --fix
fi

# --- Templates --------------------------------------------------------------

run_step "Twig template lint" \
  php bin/console lint:twig templates

# --- Formatting -------------------------------------------------------------

if [ "$MODE" = "check" ]; then
  run_step "Prettier (check)" \
    npx prettier --check .
else
  run_step "Prettier (write)" \
    npx prettier --write .
fi

# --- Summary ----------------------------------------------------------------

echo ""

if [ "${#FAILED[@]}" -eq 0 ]; then
  echo -e "${GREEN}All lint checks passed.${NC}"
  exit 0
fi

echo -e "${RED}Failed steps:${NC}"

for step in "${FAILED[@]}"; do
  echo -e "  ${YELLOW}- ${step}${NC}"
done

exit 1
