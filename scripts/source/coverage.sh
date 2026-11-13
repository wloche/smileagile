#!/bin/bash
# Coverage report builder

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")" || die "Cannot change dir"

# The folders deleted, not their files: a glob over thousands of coverage files exceeds the command line
echo "Erasing any previous reports and logs"
rm -rf ../../logs/coverages         || die "Cannot delete logs/coverages"
rm -rf ../../docs/coverage-report   || die "Cannot delete docs/coverage-report"
rm -f  ../../docs/coverage.xml      || die "Cannot delete coverage.xml"

mkdir -p ../../logs/coverages       || die "Cannot create ~/logs/coverages"
mkdir -p ../../docs/coverage-report || die "Cannot create ~/docs/coverage-report"

echo "PHPUnit in action!"
cd ../..
export XDEBUG_MODE=coverage; vendor/bin/phpunit --colors=always || die "phpunit failed"

echo "Generating the doc"
cd - || die "Cannot go the the previous directory!"
php ./xdebug_code_coverage_merge.php || die "xdebug_code_coverage_merge failed"

echo "Check out ~/docs/coverage-report"
