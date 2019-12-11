#!/bin/bash
cd "$(dirname "$0")"

TMP_FOLDER=/tmp/happy

# Cloning from Git
rm -rf $TMP_FOLDER; mkdir $TMP_FOLDER
cd $TMP_FOLDER

git clone https://github.com/wloche/team_happiness_service.git

# Zip it
cd $TMP_FOLDER/team_happiness_service
mkdir zips

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -r zips/team_happiness-${version}.zip .ebextensions/ public/ scripts/ src/ tests/ composer.json
