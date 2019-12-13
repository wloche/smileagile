#!/bin/bash
cd "$(dirname "$0")"

cd ../..

ZIP_FOLDER=~/happy_zips

isDev=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::isDev();'`
if [ ! -z "${isDev}" ]
then
    echo "ERROR: '\Core\Env::isDev()' must return false"
    exit -1
fi

# Zip it
mkdir -p ${ZIP_FOLDER}

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -r ${ZIP_FOLDER}/team_happiness-${version}.zip .ebextensions/ public/ scripts/ src/ tests/ composer.json
echo "ZIP available here: " ${ZIP_FOLDER}/team_happiness-${version}.zip

# Clean-up
rm -rf ${TMP_FOLDER}
