#!/bin/sh

cd /tmp

rm -rf

git clone --bare https://github.com/wloche/team_happiness_service.git
cd team_happiness_service.git

git filter-branch --env-filter '

OLD_EMAIL="wilfried.loche@partner.bmwgroup.com"
CORRECT_NAME="wloche"
CORRECT_EMAIL="wloche@hotmail.com"

if [ "$GIT_COMMITTER_EMAIL" = "$OLD_EMAIL" ]
then
    export GIT_COMMITTER_NAME="$CORRECT_NAME"
    export GIT_COMMITTER_EMAIL="$CORRECT_EMAIL"
fi
if [ "$GIT_AUTHOR_EMAIL" = "$OLD_EMAIL" ]
then
    export GIT_AUTHOR_NAME="$CORRECT_NAME"
    export GIT_AUTHOR_EMAIL="$CORRECT_EMAIL"
fi
' --tag-name-filter cat -- --branches --tags


git push --force --tags origin 'refs/heads/*'

cd ..
rm -rf team_happiness_service.git
