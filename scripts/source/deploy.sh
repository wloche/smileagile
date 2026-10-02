#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

die "Deprecated: use 'make build' instead, then the 'eb deploy' will show up."

cd "$(dirname "$0")" || die "Cannot change dir"
cd ../..

die "@todo: Update config.yml with updated zip file path"

#eb deploy --label team_happiness_service-v0.26.1 --message "" --timeout 60 --process || die "Mocked deployment not concluded"
eb deploy --label team_happiness_service-v1.2.0 --staged --message "V1.2.0 xxx" --timeout 60 || die "Actual deployment not concluded"
