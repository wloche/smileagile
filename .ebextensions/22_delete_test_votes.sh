#!/bin/sh
set -ex

echo "++ 22_delete_test_votes.sh: Discard test votes"
echo "// 22_delete_test_votes.sh in progress \\"

/usr/bin/mysql \
    -u $RDS_USERNAME \
    -p$RDS_PASSWORD \
    -h $RDS_HOSTNAME \
    $RDS_DB_NAME \
    < scripts/database/delete_test_votes.sql

echo "\\ 22_delete_test_votes.sh completed //"
