#!/bin/bash
#
# Applies the pending database upgrades on deploy: scripts/database/upgrades/upgrade-000NN.sql, in order, once each.
#
# Called by .ebextensions/20_database.config (container_commands, leader only), so on every deploy: compares with
# the `database.version` setting, and only applies the upgrades above it. Fails the deploy if an upgrade fails, so the
# new version of the app never runs on an old schema.
#
# Local run (f.e. in the dev container): RDS_HOSTNAME=… RDS_USERNAME=… RDS_PASSWORD=… .ebextensions/24_update_database.sh

set -euo pipefail

UPGRADES_FOLDER="scripts/database/upgrades"
DATABASE="team_happiness"

echo "// 24_update_database.sh in progress \\\\"

#--- Environment properties: in the environment, or from Elastic Beanstalk
config() {
    local name=$1
    local value=${!name:-}
    if [ -z "$value" ] && [ -x /opt/elasticbeanstalk/bin/get-config ]; then
        value=$(/opt/elasticbeanstalk/bin/get-config environment -k "$name" 2>/dev/null || true)
    fi
    echo "$value"
}

RDS_HOSTNAME=$(config RDS_HOSTNAME)
RDS_PORT=$(config RDS_PORT)
RDS_USERNAME=$(config RDS_USERNAME)
RDS_PASSWORD=$(config RDS_PASSWORD)

if [ -z "$RDS_HOSTNAME" ] || [ -z "$RDS_USERNAME" ] || [ -z "$RDS_PASSWORD" ]; then
    echo "FATAL: RDS_HOSTNAME, RDS_USERNAME and RDS_PASSWORD must be set" >&2
    exit 1
fi

#--- MariaDB client (package mariadb1011, see 20_database.config)
MYSQL=$(command -v mariadb || command -v mysql || true)
if [ -z "$MYSQL" ]; then
    echo "FATAL: no MariaDB/MySQL client found" >&2
    exit 1
fi

# The password through the environment: not visible in the process list nor in the logs
export MYSQL_PWD="$RDS_PASSWORD"
# --ssl: MySQL 8.4 users use caching_sha2_password, which needs an encrypted connection (or the server RSA key).
# --skip-ssl-verify-server-cert: same behaviour with MariaDB clients < 11.4 (no check) and >= 11.4 (check by default)
DB=("$MYSQL" --ssl --skip-ssl-verify-server-cert -h "$RDS_HOSTNAME" -P "${RDS_PORT:-3306}" -u "$RDS_USERNAME" --batch --skip-column-names "$DATABASE")

current=$("${DB[@]}" -e "select value from setting where domain = 'database' and \`key\` = 'version'")
if ! [[ "$current" =~ ^[0-9]+$ ]]; then
    echo "FATAL: cannot read the database version ('$current')" >&2
    exit 1
fi
echo "Database version: $current"

applied=0
for file in $(ls "$UPGRADES_FOLDER"/upgrade-*.sql | sort); do
    name=$(basename "$file" .sql)
    version=$((10#${name#upgrade-}))

    if [ "$version" -le "$current" ]; then
        continue
    fi

    echo "Applying $name"
    "${DB[@]}" < "$file"
    applied=$((applied + 1))
done

echo "Database version: $("${DB[@]}" -e "select value from setting where domain = 'database' and \`key\` = 'version'") ($applied upgrade(s) applied)"
echo "\\\\ 24_update_database.sh completed //"
