#!/bin/bash
# Is the web site live or under maintenance?
#
# Returns:
# 0/1 if -q (quiet option)
# Otherwise:
# - [0] Site is live
# - [1] Site is under maintenance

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

json=$(curl -s --location --request GET 'http://localhost:8080/api/settings/env/is_under_maintenance')
res=$(echo "$json" | php -r 'print_r(json_decode(file_get_contents("php://stdin"), false)->value);')

if [ "$quiet" -eq 1 ]; then
  echo "$res";
  exit 0;
fi;

if [ "$res" -eq 0 ]; then
  echo "[0] Site is live"
else
  echo "[1] Site is under maintenance"
fi;
