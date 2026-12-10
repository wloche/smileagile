#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")"

cd ../..

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'` || die "Cannot retrieve Env::getVersion()"
echo "Version from local Env.php: $version"

php scripts/source/changelog-links.php --check || echo "WARNING: CHANGELOG.md's links are not up to date (php scripts/source/changelog-links.php)"

#--- The Antigravity plugin as committed (installed from the tag's address): rebuilt from its sources, the skills, the version
built=$(mktemp -d) || die "Cannot create a temporary folder"
bash scripts/source/antigravity-plugin.sh "$built" >/dev/null 2>&1 && diff -rq "$built/smileagile" dist/antigravity/smileagile >/dev/null \
  || echo "WARNING: dist/antigravity is not up to date (./scripts/source/antigravity-plugin.sh dist/antigravity)"
rm -rf "$built"

git tag -f "v${version}" || die "Cannot tag v${version}"
git push origin "v${version}" || die "Cannot push the tag v${version}"

echo "Time to run a 'make build'"
echo
