#!/bin/bash

cd "$(dirname "$0")" || exit

echo "Erasing any previous cache"
rm -rf '/tmp/cache/i18n/'

echo "Generating PHP files based from TWIG templates"
php "./i18n.php"
cd ../..;

echo "Generating .pot file based on TWIG templates files"
find /tmp/cache/i18n -iname "*.php" -print0 | sort -z | xargs -0 xgettext --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o happiness.pot
echo "Generating vote.pot only"
find /tmp/cache/i18n -iname "vote.html.php" -print0 | xargs -0 xgettext --default-domain=happiness -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o vote.pot
echo "Generating .pot file based on ViewsController.php files"
find src/classes -iname "*.php" -print0 | sort -z | xargs -0 xgettext --default-domain=happiness -j -p ./src/locale --from-code=UTF-8 -n --omit-header -L PHP -o happiness.pot
