#!/bin/bash
# https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/custom-platform-hooks.html
mysql --user=$RDS_USERNAME --password=$RDS_PASSWORD $RDS_DB_NAME ../../../../../scripts/database/database.sql

if [ $? -eq 0 ]
then
  echo "Success: Database $RDS_DB_NAME updated."
  exit 0
else
  echo "Failure: Database $RDS_DB_NAME update failed" >&2
  exit 1
fi
