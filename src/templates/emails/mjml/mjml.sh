#!/bin/bash
export PATH=$PATH:~/node_modules/.bin

die() {
  # https://unix.stackexchange.com/questions/8759/best-practice-to-use-in-bash
  last_exit_status=$?
  IFS=' '
  printf '%s\n' "FATAL ERROR: $* (status $last_exit_status)" 1>&2
  exit 1
}

cd "$(dirname "$0")" || die "Cannot change dir"
export PATH=$PATH:../../../../node_modules/.bin

mjml --version > /dev/null || die "mjml must be setup, use 'npm install mjml'"

mjml users.validate-email.mjml --config.minify true -o ../users.validate-email.html
mjml users.activated-account.mjml --config.minify true -o ../users.activated-account.html
mjml users.forgotten-password.mjml --config.minify true -o ../users.forgotten-password.html
mjml generic-message.mjml --config.minify true -o ../generic-message.html
