#!/bin/bash
# Produces ~/cloc.json
# Uses github.com/AlDanial/cloc

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")" || die "Cannot change dir"
command -v cloc >/dev/null 2>&1 || die "missing cloc tool. use 'sudo sudo apt install cloc'"

cd ../..
cloc --json public/ scripts/ src/ tests/ composer.json CHANGELOG.md README.md > docs/cloc.json
