#!/bin/bash
# Checks production around a release, from its public pages only: nothing written, no credentials. The expected version
# and database are the local ones: Env.php and the last scripts/database/upgrades (on the release commit).
#
# Usage: ./scripts/source/release-check.sh before|after [address]
# - before the deploy: production's version and database against the local ones, says if a database snapshot is needed;
#   the zip `eb deploy` would send (.elasticbeanstalk/config.yml), checked again if it's the version's one, else to build
# - after it: the version, the database, the maintenance, the redirects, the home page and its assets, /mcp, the API's
#   description. An exit status other than 0 if a check fails
# The address: https://www.smileagile.io by default; another one, f.e. http://localhost:8080 (the dev stack): without
# the checks of production only (the redirects, its type)

PRODUCTION="https://www.smileagile.io"

die() {
  printf '%s\n' "FATAL ERROR: $*" 1>&2
  exit 1
}

when=${1:-}
[ "$when" = "before" ] || [ "$when" = "after" ] || die "Usage: $0 before|after [address]"
url=${2:-$PRODUCTION}
url=${url%/}

cd "$(dirname "$0")/../.." || die "Cannot change dir"
command -v php >/dev/null || die "php not found"

errors=0
ok() { printf '  OK     %s\n' "$*"; }
fail() {
  printf '  FAILED %s\n' "$*"
  errors=$((errors + 1))
}
# check <label> <expected> <actual>
check() {
  if [ "$2" = "$3" ]; then ok "$1: $3"; else fail "$1: '$3', expected '$2'"; fi
}
# status <address> [curl's options]: the HTTP status, 000 without an answer
status() {
  local address=$1
  shift
  curl -s -o /dev/null --max-time 20 -w '%{http_code}' "$@" "$address"
}

#--- The local version, the one to deploy
version=$(php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();') || die "Cannot read Env::getVersion()"
last=$(ls scripts/database/upgrades/upgrade-*.sql 2>/dev/null | sort | tail -1)
[ -n "$last" ] || die "No scripts/database/upgrades"
database=$(basename "$last" .sql)
database=$((10#${database#upgrade-}))

#--- The deployed one: a value of /health per line
health=$(curl -s --max-time 20 "${url}/health") || die "${url}/health doesn't answer"
values=$(printf '%s' "$health" | php -r '
  $h = json_decode(stream_get_contents(STDIN), true);
  if (!is_array($h) || !isset($h["app"]["version"])) { exit(1); }
  $e = $h["environment"] ?? [];
  $maintenance = $e["is_under_maintenance"] ?? null;
  echo implode("\n", [$h["app"]["version"], ($h["database"]["success"] ?? false) ? "connected" : "not connected",
      $h["database"]["version"] ?? "", $e["type"] ?? "",
      $maintenance === false ? "no" : ($maintenance === null ? "unknown" : trim("yes " . ($e["maintenance_reason"] ?? "")))]);
') || die "${url}/health: not the expected JSON"
{ read -r d_version; read -r d_connected; read -r d_database; read -r d_type; read -r d_maintenance; } <<< "$values"

echo "${url}: version ${d_version}, database ${d_database}. Local: version ${version}, database ${database}"

if [ "$when" = "before" ]; then
  check "Database" "connected" "$d_connected"
  check "Maintenance" "no" "$d_maintenance"

  newest=$(printf '%s\n%s\n' "$version" "$d_version" | sort -t. -k1,1n -k2,2n -k3,3n | tail -1)
  if [ "$version" = "$d_version" ]; then
    fail "Version: ${version} is already deployed"
  elif [ "$newest" = "$version" ]; then
    ok "Version: ${d_version} to ${version}"
  else
    fail "Version: the local one (${version}) is older than the deployed one (${d_version})"
  fi

  #--- The zip `eb deploy` sends: still the former version's until `make build`, not a failure
  built=""
  artifact=$(sed -nE 's/^ +artifact: *//p' .elasticbeanstalk/config.yml 2>/dev/null | head -1)
  if [ "$(basename "$artifact")" != "smileagile-${version}-prod.zip" ]; then
    printf '  TO DO  %s\n' "Zip: ${version} isn't built (make build), eb deploy would send: ${artifact:-none}"
  elif [ ! -f "$artifact" ]; then
    fail "Zip: ${artifact} doesn't exist"
  elif zip_check=$(bash scripts/source/release-zip-check.sh "$artifact" "v${version}" prod 2>&1); then
    built=1
    ok "Zip: ${zip_check}"
  else
    fail "Zip: ${artifact} is refused"
    printf '%s\n' "$zip_check" | sed 's/^/           /'
  fi

  if ! [[ "$d_database" =~ ^[0-9]+$ ]]; then
    fail "Database version: '${d_database}', not a number"
  elif [ "$d_database" -eq "$database" ]; then
    ok "Database version: ${database}, nothing to upgrade, no snapshot needed"
  elif [ "$d_database" -gt "$database" ]; then
    fail "Database version: the local one (${database}) is older than the deployed one (${d_database})"
  else
    snapshot="smileagile-before-${version//./-}"
    ok "Database version: ${d_database} to ${database}"
    echo
    echo "SNAPSHOT NEEDED before the deploy: it upgrades the database"
    echo "aws rds create-db-snapshot --db-instance-identifier smileagile-db --db-snapshot-identifier ${snapshot}"
    echo "aws rds wait db-snapshot-available --db-snapshot-identifier ${snapshot}"
  fi
else
  check "Version" "$version" "$d_version"
  check "Database" "connected" "$d_connected"
  check "Database version" "$database" "$d_database"
  check "Maintenance" "no" "$d_maintenance"

  if [ "$url" = "$PRODUCTION" ]; then
    check "Environment" "PROD" "$d_type"
    # Each redirect, not followed: once, straight to https on www; signed-in pages too
    for address in "http://www.smileagile.io/" "https://smileagile.io/" "https://smileagile.io/views/teams"; do
      check "$address" "301 ${PRODUCTION}/${address#*.io/}" "$(curl -s -o /dev/null --max-time 20 -w '%{http_code} %{redirect_url}' "$address")"
    done
  fi

  #--- The home page, then each CSS and JS it loads
  home=$(curl -s --max-time 20 -H 'Cache-Control: no-cache' "${url}/")
  check "Home page" "200" "$(status "${url}/")"
  assets=$(printf '%s' "$home" | grep -oE '(src|href)="/assets/(css|js)/[^"]+"' | sed -E 's/^[a-z]+="([^"]+)"$/\1/' | sort -u)
  [ -n "$assets" ] || fail "Home page: no CSS nor JS found in it"
  while IFS= read -r asset; do
    [ -n "$asset" ] && check "$asset" "200" "$(status "${url}${asset}")"
  done <<< "$assets"

  check "/mcp without a token" "401" "$(status "${url}/mcp" -X POST)"
  check "/openapi.yaml" "200" "$(status "${url}/openapi.yaml")"
fi

echo
[ "$errors" -eq 0 ] || die "${errors} check(s) failed"
if [ "$when" = "after" ]; then
  echo "${version} is deployed"
elif [ -n "$built" ]; then
  echo "Ready to deploy ${version}"
else
  echo "Ready to build ${version}, then run this check again before the deploy"
fi
