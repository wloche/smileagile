#!/bin/bash

cd "$(dirname "$0")"
cd ../..;

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -r zips/team_happiness-${version}.zip .ebextensions/ public/ scripts/ src/ tests/ cache/ composer.json
