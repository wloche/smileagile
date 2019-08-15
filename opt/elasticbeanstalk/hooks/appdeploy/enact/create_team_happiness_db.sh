#!/bin/bash
# https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/custom-platform-hooks.html
mysql -uthUser ../../../../../scripts/database/database.sql
