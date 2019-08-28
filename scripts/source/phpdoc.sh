#!/bin/bash
cd "$(dirname "$0")"
cd ../..
vendor/phpdocumentor/phpdocumentor/bin/phpdoc -d public/ -d src/ -t docs/php/
