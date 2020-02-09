#!/bin/bash
export PATH=$PATH:~/node_modules/.bin
mjml users.validate-email.mjml --config.minify true -o ../users.validate-email.html
mjml users.activated-account.mjml --config.minify true -o ../users.activated-account.html
