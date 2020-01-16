#!/bin/bash
cd "$(dirname "$0")"

TMP_FOLDER=/tmp/happy
ZIP_FOLDER=~/happy_zips

# Cloning from Git
rm -rf ${TMP_FOLDER}; mkdir ${TMP_FOLDER}
cd ${TMP_FOLDER}

git clone https://github.com/wloche/team_happiness_service.git

# Check the Env::isDev() returns false

cd ${TMP_FOLDER}/team_happiness_service
#mkdir zips

isDev=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::isDev();'`
if [ ! -z "${isDev}" ]
then
    echo "ERROR: '\Core\Env::isDev()' must return false"
    exit -1
fi

# Minify them all!
php ./scripts/source/minify_js.php
php ./scripts/source/minify_css.php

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
