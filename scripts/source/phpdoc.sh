#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

if [ -f /.dockerenv ]
then
  die "Run this command within your host '$0' instead of this container."
fi

if ! command -v docker &> /dev/null
then
    die "docker could not be found"
fi

cd "$(dirname "$0")"
cd ../..

rm -rf "docs/php"; mkdir "docs/php"
docker run --rm -v $(pwd):/data phpdoc/phpdoc:3
