#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")" || die "Cannot change dir"

TMP_FOLDER=/tmp/happy
ZIP_FOLDER=~/happy_zips

# Cloning from Git
rm -rf ${TMP_FOLDER}; mkdir ${TMP_FOLDER}
cd ${TMP_FOLDER} || die "Cannot change dir to ${TMP_FOLDER}"

git clone https://github.com/wloche/team_happiness_service.git  || die "git clone failed"

# Check the Env::isDev() returns false

cd ${TMP_FOLDER}/team_happiness_service || die "Cannot change dir to ${TMP_FOLDER}/team_happiness_service"
#mkdir zips

isDev=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::isDev();'`
if [ ! -z "${isDev}" ]
then
    echo "ERROR: '\Core\Env::isDev()' must return false"
    exit 1
fi

composer install --no-dev || die "composer install failed"

# Minify them all!
php ./scripts/source/minify_js.php  || die "minify_js failed"
php ./scripts/source/minify_css.php || die "minify_css failed"

# Clean-up non minified files
rm public/js/*.js
rm public/css/*.css

# Zip it
mkdir -p ${ZIP_FOLDER}

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -r ${ZIP_FOLDER}/team_happiness-${version}.zip .ebextensions/ public/ scripts/database src/ tests/ composer.json
echo "ZIP available here: " ${ZIP_FOLDER}/team_happiness-${version}.zip

# Clean-up
rm -rf ${TMP_FOLDER}
