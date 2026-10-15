#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")" || die "Cannot change dir"

echo "Erasing any previous cache"
rm -rf '/tmp/cache/i18n/'
mkdir -p '/tmp/cache/i18n/'

echo "Generating PHP files based from TWIG templates"
php "./i18n.php" || die "i18n.php in error"
cd ../..;

echo "Generating .pot file based on TWIG templates files"
find /tmp/cache/i18n -iname "*.php" -print0 | sort -z | xargs -0 xgettext --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o happiness.pot
echo "Generating vote.pot only"
find /tmp/cache/i18n -iname "vote.html.php" -print0 | xargs -0 xgettext --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o vote.pot
find /tmp/cache/i18n -iname "layout.html.php" -print0 | xargs -0 xgettext --join-existing --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o vote.pot
find /tmp/cache/i18n -iname "vote-og.html.php" -print0 | xargs -0 xgettext --join-existing --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o vote.pot
echo "Generating .pot file based on ViewsController.php files"
find src/classes -iname "*.php" -print0 | sort -z | xargs -0 xgettext --default-domain=happiness -j -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o happiness.pot
