#!/bin/bash
export PATH=$PATH:~/node_modules/.bin
mjml users.validate-email.mjml --config.minify false -o ../users.validate-email.html
#mjml users.validate-email.mjml --config.minify true -o users.validate-email.html
