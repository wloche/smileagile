#!/bin/bash
# Checks a release's zip before it can be deployed: its version is the tag's, its flavor the one asked, and what the
# server needs is in it. Every problem is listed, then an exit status other than 0. Run by release.sh; by hand:
#
# Usage: ./scripts/source/release-zip-check.sh <zip> <tag> <prod|uat|dev> (the tag: v1.16.1 or 1.16.1)
#   f.e. ./scripts/source/release-zip-check.sh ~/happy_zips/smileagile-1.16.1-prod.zip v1.16.1 prod

die() {
  printf '%s\n' "FATAL ERROR: $*" 1>&2
  exit 1
}

[ $# -eq 3 ] || die "Usage: $0 <zip> <tag> <prod|uat|dev>"
zip=$1
tag="v${2#v}" # With or without its "v"
FLAVOR=$(printf '%s' "$3" | tr '[:lower:]' '[:upper:]')

command -v unzip >/dev/null || die "unzip not found"
unzip -tqq "$zip" >/dev/null 2>&1 || die "Not a valid zip: $zip"
entries=$(unzip -Z1 "$zip") || die "Cannot list $zip"

errors=0
error() {
  printf '%s\n' "ERROR: $*" 1>&2
  errors=$((errors + 1))
}

#--- The version and the flavor, from the Env.php deployed
env=$(unzip -p "$zip" src/classes/Core/Env.php 2>/dev/null)
version=$(printf '%s\n' "$env" | sed -nE 's/.*VERSION_(MAJOR|MINOR|PATCH) = ([0-9]+);.*/\2/p' | paste -sd. -)
[ "v${version}" = "$tag" ] || error "Env.php's version is '${version}', the tag is '${tag}'"
printf '%s\n' "$env" | grep -qE "DEPLOYED_ENV = self::_${FLAVOR};" || error "Env.php's DEPLOYED_ENV isn't _${FLAVOR}"

#--- What the server needs: a regular expression per file, whole paths
v=$(printf '%s' "$version" | sed 's/\./\\./g')
while IFS= read -r file; do
  # Not a pipe to `grep -q`: it stops reading at its first match
  grep -qE "^${file}$" <<< "$entries" || error "Missing in the zip: $(printf '%s' "$file" | tr -d '\\')"
done <<LIST
composer\.json
composer\.lock
CHANGELOG\.md
\.ebextensions/02_php-settings\.config
\.ebextensions/10_security-group\.config
\.ebextensions/20_database\.config
\.ebextensions/24_update_database\.sh
\.platform/httpd/conf\.d/cloudfront\.conf
\.platform/hooks/postdeploy/.+
public/index\.php
public/\.htaccess
public/openapi\.json
public/openapi\.yaml
public/assets/css/${v}/smileagile\.min\.css
public/assets/js/${v}/main\.min\.js
public/assets/js/${v}/jquery-[0-9.]+\.min\.js
public/assets/skills/${v}/smileagile-skills\.zip
scripts/database/upgrades/upgrade-[0-9]+\.sql
src/templates/layout\.html
src/locale/fr/LC_MESSAGES/happiness\.mo
LIST

#--- What must stay out: the Photoshop sources, versioned in the repository, never read in production
psd=$(grep -iE '\.psd$' <<< "$entries") && error "Photoshop sources in the zip: ${psd}"

[ "$errors" -eq 0 ] || die "$(basename "$zip"): ${errors} problem(s), not to deploy"
echo "$(basename "$zip"): checked, version ${version}, ${FLAVOR}"
