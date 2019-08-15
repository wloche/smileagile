#!/bin/bash
# https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/custom-platform-hooks.html
mysql --user=$RDS_USERNAME --password=$RDS_PASSWORD $RDS_DB_NAME ../../../../../scripts/database/database.sql
