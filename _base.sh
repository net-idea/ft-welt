# shellcheck shell=bash
# _base.sh — common color helpers shared by every shell script in this repo.
#
# Usage (path-safe so it works no matter what cwd the caller has):
#     . "$(dirname "$0")/_base.sh"
#
# Provides the project's standard UPPERCASE color variables. When stdout is
# not a TTY (logs, CI pipes) every variable expands to an empty string so
# colored markup never ends up in log files.

if [ -t 1 ] && command -v tput >/dev/null 2>&1 && [ "$(tput colors 2>/dev/null || echo 0)" -ge 8 ]; then
  RED=$(tput setaf 1)
  GREEN=$(tput setaf 2)
  BLUE=$(tput setaf 4)
  YELLOW=$(tput bold)$(tput setaf 3)
  NC=$(tput sgr0)
else
  RED=""
  GREEN=""
  BLUE=""
  YELLOW=""
  NC=""
fi
