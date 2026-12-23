#!/bin/bash

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

usage() {
  echo "Usage: $0 [ -h ] [ -q ] [ -t GIT_TAG ] [ -f prod|uat|dev ]" 1>&2
}

#ZIP_PREFIX="team_happiness"
ZIP_PREFIX="smileagile"

# Check isProd is true
deployedEnv() {
  flavor=$1
  Flavor="${flavor^}"
  FLAVOR="${flavor^^}"

  tput bold; echo "Check isProd is true (Git)"; tput sgr0
  isProd=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::isProd();'`
  if [ -z "${isProd}" ]
  then
      die "ERROR: '\Core\Env::isProd()' must return true (Git)"
  fi

  # Update the code/env
  sed -i 's/DEPLOYED_ENV = self::_PROD/DEPLOYED_ENV = self::_'"$FLAVOR"'/g' "./src/classes/Core/Env.php"

  tput bold; echo "Check is${Flavor} is true (deployed)"; tput sgr0
  isEnv=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::is'${Flavor}'();'`
  if [ -z "${isEnv}" ]
  then
      die "ERROR: '\Core\Env::is${Flavor}()' must return true (deployed)"
  fi
}

quiet=0
verbose=0
tag=""
flavor="prod"
while getopts "qh?vt:f:" opt; do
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
    f)
      flavor=$OPTARG
      if [[ "$flavor" != "prod" && "$flavor" != "uat" && "$flavor" != "dev" ]]; then
        die "Unknown flavor: $flavor"
      fi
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
# Same folder, as seen from the host when running in the build container (set by `make build`)
HOST_ZIP_FOLDER="${HOST_ZIP_FOLDER:-${ZIP_FOLDER}}"

# Extracting from Git tag
tput bold; echo "Extracting from Git tag ${tag}"; tput sgr0

rm -rf ${TMP_FOLDER}; mkdir -p ${TMP_FOLDER}/smileagile
cd $SCRIPT_FOLDER/../..
#git archive --format=tar https://github.com/wloche/smileagile.git /tree/${tag} -o ${TMP_FOLDER}/happy-${tag}.tar
git archive --format=tar "${tag}" -o "${TMP_FOLDER}/happy-${tag}.tar"

# Extracting locally
cd ${TMP_FOLDER}/smileagile || die "Cannot change dir to ${TMP_FOLDER}"
tar xf "../happy-${tag}.tar"
cd ${TMP_FOLDER}/smileagile || die "Cannot change dir to ${TMP_FOLDER}/smileagile"

# Check isEnv is true
deployedEnv "$flavor"

# The API's OpenAPI description first, from the composer.json as committed: zircote/swagger-php is a dev dependency,
# and yaml_update.py removes require-dev (production's server, UAT's relative); without Xdebug (the tests' coverage, not
# in the build image)
tput bold; echo "OpenAPI description"; tput sgr0
composer -q install --ignore-platform-req=ext-xdebug || die "composer install (dev) failed"
openapi_server="https://www.smileagile.io"
[ "$flavor" = "prod" ] || openapi_server="/"
php ./scripts/source/openapi.php public "$openapi_server" || die "openapi failed"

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
rm public/assets/js/*.js
rm public/assets/css/*.css

# The skills' zips, versioned as the CSS and the JS (AssetExtension::asset()): /assets/skills/<version>/
version=`php -r 'require "./src/classes/Core/Env.php"; echo \Core\Env::getVersion();'`
tput bold; echo "Skills' zips"; tput sgr0
bash ./scripts/source/skills-zip.sh "public/assets/skills/${version}" || die "skills-zip failed"

# Zip it
tput bold; echo "ZIP"; tput sgr0
mkdir -p ${ZIP_FOLDER}

${SCRIPT_FOLDER}/yaml_update.py  --composer_file="composer.json" || die "composer.json update failed"

zip_file=${ZIP_PREFIX}-${version}-${flavor}.zip
# Built aside, renamed once checked: a refused zip never takes the place of the one the EB CLI deploys; and always a new
# file, as zip adds to an existing one (the files removed since would stay)
unchecked="${ZIP_FOLDER}/${ZIP_PREFIX}-${version}-${flavor}.unchecked.zip"
rm -f "${unchecked}"
# Without the Photoshop sources (f.e. src/images/*.psd): versioned in the repository, never read in production
zip -qr "${unchecked}" .ebextensions/ .platform/ public/ scripts/database src/ tests/ composer.json composer.lock CHANGELOG.md README.md phpunit.xml \
  -x '*.psd' '*.PSD' || die "zip failed"
bash "${SCRIPT_FOLDER}/release-zip-check.sh" "${unchecked}" "${tag}" "${flavor}" || die "The zip is refused, see above: ${HOST_ZIP_FOLDER}/$(basename "${unchecked}")"
mv -f "${unchecked}" "${ZIP_FOLDER}/${zip_file}" || die "Cannot rename ${unchecked}"
echo "ZIP available here: "; tput bold; echo "${HOST_ZIP_FOLDER}/${zip_file}"; tput sgr0

# Clean-up
echo "Clean-up and end";
rm -rf ${TMP_FOLDER}

# Back to the script's directory
cd "${SCRIPT_FOLDER}"
CONFIG_YML="../../.elasticbeanstalk/config.yml"
# The EB CLI deploys its artifact to production: a prod build only (a uat or dev one would be deployed next)
if [ "${flavor}" != "prod" ]; then
	tput bold; echo "Skipping ${CONFIG_YML} update (a ${flavor} build)"; tput sgr0
	echo "Build is there '${HOST_ZIP_FOLDER}/${zip_file}'"
elif [ -f "${CONFIG_YML}" ]; then
	"${SCRIPT_FOLDER}"/yaml_update.py  --eb_config_file="${CONFIG_YML}" --deploy_version="$version"-"$flavor" --zip_folder="${HOST_ZIP_FOLDER}" || die "Cannot update eb_config_file"
	echo "### Almost there! One last command to deploy ###"
	tput bold; echo "eb deploy --label $ZIP_PREFIX-v$version-$flavor --staged --message \"xxx\""; tput sgr0
else
	tput bold; echo "Skipping ${CONFIG_YML} update (not present)"; tput sgr0
	echo "Build is there '${HOST_ZIP_FOLDER}/${zip_file}'"
fi

# Back to original working directory
cd "$current_path" || die "Cannot go to $current_path"

echo
