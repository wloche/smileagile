#!/bin/sh
set -ex

echo "++ 23_update_votes.sh: Update already completed"
exit

echo "// 23_update_votes.sh in progress \\"

/usr/bin/mysql \
    -u $RDS_USERNAME \
    -p$RDS_PASSWORD \
    -h $RDS_HOSTNAME \
    $RDS_DB_NAME \
    < scripts/database/update_votes.sql

echo "\\ 23_update_votes.sh completed //"
