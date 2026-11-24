#!/bin/bash
# Generates the HTML emails (src/templates/emails/*.html) from the MJML templates.
#
# Uses the local `mjml` when installed (`npm install mjml`), otherwise runs it with Docker.
# Docker settings can be overridden, f.e. `MJML_VERSION=4.15.3 ./mjml.sh`:
# - MJML_DOCKER_IMAGE: Node.js image, default `node:current`
# - MJML_VERSION: mjml version, default `5.4.1`
#
# The <mj-title>'s Twig tags in single quotes (`{% trans '...' %}`): mjml copies the title into the `aria-label`
# attribute of the email's wrapper, where double quotes would end the attribute. The includes (header, footer) are
# allowed explicitly: mjml 5 disables them by default

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

MJML_DOCKER_IMAGE=${MJML_DOCKER_IMAGE:-node:current}
MJML_VERSION=${MJML_VERSION:-5.4.1}

TEMPLATES="users.validate-email users.activated-account users.forgotten-password users.identity-linked users.account-deleted users.new-account generic-message"

cd "$(dirname "$0")" || die "Cannot change dir"
export PATH=$PATH:~/node_modules/.bin:../../../../node_modules/.bin

if command -v mjml >/dev/null 2>&1; then
  mjml --version > /dev/null || die "mjml must be setup, use 'npm install mjml'"

  for template in $TEMPLATES; do
    mjml "$template.mjml" --config.minify true --config.allowIncludes true -o "../$template.html" || die "Cannot generate $template.html"
  done
elif command -v docker >/dev/null 2>&1; then
  echo "mjml is not installed, using Docker: $MJML_DOCKER_IMAGE, mjml@$MJML_VERSION"

  # Mount the emails directory, as the HTML files are generated in the parent directory.
  # One container for all the templates, so mjml is only downloaded once.
  # --user: the generated files belong to the current user, not root
  docker run --rm \
    --user "$(id -u):$(id -g)" \
    -e npm_config_cache=/tmp/.npm \
    -e npm_config_update_notifier=false \
    -e npm_config_loglevel=error \
    -e MJML_VERSION="$MJML_VERSION" \
    -e TEMPLATES="$TEMPLATES" \
    -v "$(cd .. && pwd)":/app \
    -w /app/mjml \
    "$MJML_DOCKER_IMAGE" \
    sh -c 'for template in $TEMPLATES; do
             npx --yes "mjml@$MJML_VERSION" "$template.mjml" --config.minify true --config.allowIncludes true -o "../$template.html" || exit 1
           done' \
    || die "Cannot generate the emails with Docker"
else
  die "mjml is not installed (use 'npm install mjml') and docker could not be found"
fi
