#!/bin/bash
cd "$(dirname "$0")"
cd ../..

PHPDOC_PHAR=vendor/phpDocumentor.phar
if [ ! -f "$PHPDOC_PHAR" ]; then
    echo "$PHPDOC_PHAR does not exist"
    exit 1
fi

command -v php >/dev/null 2>&1 || { echo >&2 "PHP CLI is mandatory"; exit 1; }

php $PHPDOC_PHAR -d ./ -t docs/php/ --ignore=vendor/*