#!/bin/bash
# Draws the social sharing images (Open Graph, 1200x630) into public/assets/images, from og.html, with Chrome headless:
# og-SmileAgile-v5-en.png, -fr.png (the default), -changelog.png (English only, as the changelog), and a page in its
# languages: -privacy-en.png, -privacy-fr.png, -terms-*, -faq-*, -documentation-*, -pricing-*, -about-*,
# -contact-*, -scrum-master-*, -ai-assistants-*, -skills-* (the guides), -account-* (an account's steps)
#
# A backup plan: the images may be redrawn with Photoshop, same names. New images: a new version (v6), and their
# references (Core\Env, changelog-og.html): the platforms and CloudFront cache the images.
#
# Usage: ./scripts/og-images/og-images.sh [variant ...] (all of them by default, f.e. pricing-en pricing-fr;
# CHROME=/path/to/chrome to use another Chrome)

die() {
  printf '%s\n' "FATAL ERROR: $*" 1>&2
  exit 1
}

CHROME=${CHROME:-"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"}
VERSION=v5

cd "$(dirname "$0")" || die "Cannot change dir"
[ -x "$CHROME" ] || die "Chrome not found: $CHROME"

VARIANTS="en fr changelog privacy-en privacy-fr terms-en terms-fr faq-en faq-fr documentation-en documentation-fr
          pricing-en pricing-fr about-en about-fr contact-en contact-fr scrum-master-en scrum-master-fr
          ai-assistants-en ai-assistants-fr skills-en skills-fr account-en account-fr"

for variant in ${*:-$VARIANTS}; do
  # --allow-file-access-from-files: the fonts are local files; the virtual time lets them load before the capture
  "$CHROME" --headless --disable-gpu --hide-scrollbars --allow-file-access-from-files \
    --force-device-scale-factor=1 --window-size=1200,630 --virtual-time-budget=3000 \
    --screenshot="../../public/assets/images/og-SmileAgile-$VERSION-$variant.png" \
    "file://$(pwd)/og.html?v=$variant" 2>/dev/null || die "Cannot draw the $variant image"
  echo "public/assets/images/og-SmileAgile-$VERSION-$variant.png"
done
