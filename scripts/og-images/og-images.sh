#!/bin/bash
# Draws the social sharing images (Open Graph, 1200x630) into public/images, from og.html, with Chrome headless:
# og-SmileAgile-v5-en.png, og-SmileAgile-v5-fr.png, og-SmileAgile-v5-changelog.png
#
# A backup plan: the images may be redrawn with Photoshop, same names. New images: a new version (v6), and their
# references (Core\Env, changelog-og.html): the platforms and CloudFront cache the images.
#
# Usage: ./scripts/og-images/og-images.sh (CHROME=/path/to/chrome to use another Chrome)

die() {
  printf '%s\n' "FATAL ERROR: $*" 1>&2
  exit 1
}

CHROME=${CHROME:-"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"}
VERSION=v5

cd "$(dirname "$0")" || die "Cannot change dir"
[ -x "$CHROME" ] || die "Chrome not found: $CHROME"

for variant in en fr changelog; do
  # --allow-file-access-from-files: the fonts are local files; the virtual time lets them load before the capture
  "$CHROME" --headless --disable-gpu --hide-scrollbars --allow-file-access-from-files \
    --force-device-scale-factor=1 --window-size=1200,630 --virtual-time-budget=3000 \
    --screenshot="../../public/images/og-SmileAgile-$VERSION-$variant.png" \
    "file://$(pwd)/og.html?v=$variant" 2>/dev/null || die "Cannot draw the $variant image"
  echo "public/images/og-SmileAgile-$VERSION-$variant.png"
done
