#!/bin/sh
set -ex

echo "++ 24_update_database.sh: Update already completed"
exit

#echo "// 24_update_database.sh in progress \\"
#
#/usr/bin/mysql \
#    -u $RDS_USERNAME \
#    -p$RDS_PASSWORD \
#    -h $RDS_HOSTNAME \
#    $RDS_DB_NAME \
#    < scripts/database/upgrades/upgrade-00005.sql
#
#echo "\\ 24_update_database.sh completed //"
