#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

die "Deprecated: use 'make build' instead."

cd "$(dirname "$0")"
cd ../..;

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -r zips/team_happiness-${version}.zip .ebextensions/ public/ scripts/ src/ tests/ composer.json
