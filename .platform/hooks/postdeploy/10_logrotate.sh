#!/bin/bash
# Apache's logs, kept 30 days (the privacy policy's period, Core\App::LOG_DAYS): rotated daily, not past 10 MB as the
# platform's rule does (months with little traffic). Its hourly task still runs it: "daily" rotates once a day.
# Run after each deployment and instance launch; .platform/confighooks/postdeploy after a configuration change.
set -euo pipefail

shopt -s nullglob
rules=(/etc/logrotate.elasticbeanstalk.hourly/*httpd*)
if [ ${#rules[@]} -eq 0 ]; then
    echo "No platform logrotate rule for httpd: nothing changed" >&2
    exit 0
fi

for rule in "${rules[@]}"; do
    cat > "$rule" <<'RULE'
/var/log/httpd/* {
 su root root
 daily
 rotate 30
 maxage 30
 missingok
 compress
 notifempty
 copytruncate
 dateext
 dateformat -%Y%m%d-%s
 olddir /var/log/httpd/rotated
}
RULE
done
