#!/bin/bash
# What is the current version of the schema/database?
#
# Returns:
# 18 if -q (quiet option)
# Otherwise:
# database.version=18

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

usage() {
  echo "Usage: $0 [ -h ] [ -q ]" 1>&2
}

if [ ! -x "$(which curl)" ]; then
  die "curl is not found."
fi;

if [ ! -x "$(which php)" ]; then
  die "php is not found."
fi;

quiet=0
while getopts "qh" opt; do
  case "$opt" in
    h|\?)
      usage
      exit 0
      ;;
    q)
      quiet=1
      ;;
    :)
      die "${OPTARG} requires an argument."
      ;;
    *)
      die "Unknown option: $opt"
      ;;
  esac
done

json=$(curl -sf --location --request GET 'http://localhost:80/api/settings/database/version')
[ "$?" -ne 0 ] && die "Error fetching http://localhost:80/api/settings/database/version";

res=$(echo "$json" | php -r 'print_r(json_decode(file_get_contents("php://stdin"), false)->value);')

if [ "$quiet" -eq 1 ]; then
  echo "$res";
  exit 0;
fi;

echo "database.version=$res"
