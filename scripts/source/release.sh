#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

usage() {
  echo "Usage: $0 [ -h ] [ -q ] [ -t GIT_TAG ]" 1>&2
}

quiet=0
verbose=0
tag=""
while getopts "qh?vt:" opt; do
  case "$opt" in
    h|\?)
      usage
      exit 0
      ;;
    v)
      verbose=1
      ;;
    q)
      quiet=1
      ;;
    t)
      tag=$OPTARG
      if [ ! $(git tag -l "$tag") ]; then
        die "Unknown Git tag: $tag"
      fi
      ;;
    :)
      die "${OPTARG} requires an argument."
      ;;
    *)
      die "Unknown option: $opt"
      ;;
  esac
done

current_path=$PWD

if [ -z "${tag}" ]
then
  tag=`git tag --sort=committerdate | tail -1` || die "Cannot get the Git Tags"
  echo "Tag '${tag}' will be used (from Git)"
else
  echo "Tag '${tag}' will be used (from argument)"
fi

cd "$(dirname "$0")" || die "Cannot change dir"

SCRIPT_FOLDER=`pwd`
TMP_FOLDER=/tmp/happy
ZIP_FOLDER=~/happy_zips

# Extracting from Git tag
tput bold; echo "Extracting from Git tag ${tag}"; tput sgr0

rm -rf ${TMP_FOLDER}; mkdir -p ${TMP_FOLDER}/team_happiness_service
cd $SCRIPT_FOLDER/../..
#git archive --format=tar https://github.com/wloche/team_happiness_service.git /tree/${tag} -o ${TMP_FOLDER}/happy-${tag}.tar
git archive --format=tar "${tag}" -o "${TMP_FOLDER}/happy-${tag}.tar"

# Extracting locally
cd ${TMP_FOLDER}/team_happiness_service || die "Cannot change dir to ${TMP_FOLDER}"
tar xf "../happy-${tag}.tar"
cd ${TMP_FOLDER}/team_happiness_service || die "Cannot change dir to ${TMP_FOLDER}/team_happiness_service"

# Check isProd is true
tput bold; echo "Check isProd is true"; tput sgr0
isProd=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::isProd();'`
if [ -z "${isProd}" ]
then
    die "ERROR: '\Core\Env::isProd()' must return true"
fi

${SCRIPT_FOLDER}/yaml_update.py  --composer_file="composer.json" || die "composer.json update failed"
tput bold; echo "Composer install"; tput sgr0
composer -q install --no-dev || die "composer install failed"

# Minify them all!
tput bold; echo "Minify JS files"; tput sgr0
php ./scripts/source/minify_js.php  || die "minify_js failed"
tput bold; echo "Minify CSS files"; tput sgr0
php ./scripts/source/minify_css.php || die "minify_css failed"

# Clean-up non minified files
tput bold; echo "Clean-up non minified files"; tput sgr0
rm public/js/*.js
rm public/css/*.css

# Zip it
tput bold; echo "ZIP"; tput sgr0
mkdir -p ${ZIP_FOLDER}

${SCRIPT_FOLDER}/yaml_update.py  --composer_file="composer.json" || die "composer.json update failed"

version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
zip -qr ${ZIP_FOLDER}/team_happiness-${version}.zip .ebextensions/ public/ scripts/database src/ tests/ composer.json CHANGELOG.md README.md
echo "ZIP available here: "; tput bold; echo ${ZIP_FOLDER}/team_happiness-${version}.zip; tput sgr0

# Clean-up
echo "Clean-up and end";
rm -rf ${TMP_FOLDER}

# Back to the script's directory
cd "${SCRIPT_FOLDER}"
CONFIG_YML="../../.elasticbeanstalk/config.yml"
if [ -f "${CONFIG_YML}" ]; then
	${SCRIPT_FOLDER}/yaml_update.py  --eb_config_file="${CONFIG_YML}" --deploy_version=$version || die "Cannot update eb_config_file"
else
	tput bold; echo "Skipping ${CONFIG_YML} update (not present)"; tput sgr0
fi

# Back to original working directory
cd "$current_path" || die "Cannot go to $current_path"

echo

if [ -f "${CONFIG_YML}" ]; then
	echo "### Almost there! One last command to deploy ###"
	tput bold; echo "eb deploy --label team_happiness_service-v$version --staged --message \"xxx\""; tput sgr0
else
	echo "Build is there '${ZIP_FOLDER}/team_happiness-${version}.zip'"
fi

