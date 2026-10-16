#!/bin/bash
# Takes the documentation's screenshots (public/assets/images/documentation/product-*-v1.4-{en,fr}.webp) from the local dev
# stack and its demo data (the department "Mythical Creatures", the team Phoenix): Chrome headless, signed in as the
# first administrator (scripts/source/mint-jwt.php), in English and in French, the light theme. Only the demo data is
# shown: the other teams and departments are left out of the pictures.
#
# The Scrum Master's guide: the sign-up page, the emails (render-email.php), a new team, and a survey from its creation
# to its closing (a real one on Phoenix, deleted afterwards). The AI assistants' guide: My Profile's token form, the
# consent page (an OAuth client registered, deleted afterwards).
#
# Usage: ./scripts/screenshots/screenshots.sh [shot ...] (all of them by default: teams morale comments department
# signup emails team survey token consent;
# CHROME=/path/to/chrome to use another Chrome). Needs `make dev` running and the demo data (upgrade-00022.sql).

die() {
  printf '%s\n' "FATAL ERROR: $*" 1>&2
  exit 1
}

CHROME=${CHROME:-"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"}
PORT=9334

cd "$(dirname "$0")" || die "Cannot change dir"
[ -x "$CHROME" ] || die "Chrome not found: $CHROME"
command -v node >/dev/null || die "Node.js not found"

#--- A session of the first administrator (1 hour)
JWT=$(docker exec -w /var/www/src smileagile-web-dev php scripts/source/mint-jwt.php 1) || die "Cannot mint a session: is the dev stack up?"

#--- A throwaway Chrome, driven through its DevTools protocol
PROFILE=$(mktemp -d)
"$CHROME" --headless --disable-gpu --hide-scrollbars --remote-debugging-port=$PORT --user-data-dir="$PROFILE" \
  --no-first-run --lang=en-US about:blank 2>/dev/null &
CHROME_PID=$!
trap 'kill $CHROME_PID 2>/dev/null; wait $CHROME_PID 2>/dev/null; rm -rf "$PROFILE"' EXIT
for _ in $(seq 1 50); do
  curl -s "http://127.0.0.1:$PORT/json/version" >/dev/null && break
  sleep 0.2
done

JWT="$JWT" PORT=$PORT node screenshots.mjs "$@" || die "Cannot take the screenshots"
