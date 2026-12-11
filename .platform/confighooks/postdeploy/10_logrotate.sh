#!/bin/bash
# After a configuration change (the platform may write its rules again): the same as after a deployment
exec "$(dirname "$0")/../../hooks/postdeploy/10_logrotate.sh"
