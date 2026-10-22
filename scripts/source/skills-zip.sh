#!/bin/bash
# The agent skills' zips (skills/<name>/SKILL.md), to download:
# - smileagile-skills.zip: all the skills at once, each skill's folder at the zip's root (Claude Code:
#   `unzip smileagile-skills.zip -d ~/.claude/skills`)
# - <name>.zip: one per skill, its folder at the zip's root (Claude takes one skill per zip)
# The skills' README.md stays out (on GitHub and the pages), and so do the hidden files.
#
# Usage: ./scripts/source/skills-zip.sh <folder>
# - release.sh: public/assets/skills/<version>, versioned as the CSS and the JS (AssetExtension::asset())
# - in dev: public/assets/skills (git-ignored), for the links to work locally

die() {
  printf '%s\n' "FATAL ERROR: $* (status $?)" 1>&2
  exit 1
}

[ $# -eq 1 ] || die "Usage: $0 <folder>"
command -v zip >/dev/null || die "zip not found"

#--- The output folder, absolute: the zips are made from the skills' folder
mkdir -p "$1" || die "Cannot create $1"
OUT=$(cd "$1" && pwd) || die "Cannot change dir to $1"

cd "$(dirname "$0")/../../skills" || die "Cannot change dir to skills/"

#--- The skills: the folders holding a SKILL.md
skills=()
for folder in */; do
  [ -f "${folder}SKILL.md" ] && skills+=("${folder%/}")
done
[ ${#skills[@]} -gt 0 ] || die "No skill in skills/"

#--- Rebuilt from scratch: a skill removed leaves no zip
rm -f "$OUT"/*.zip

for skill in "${skills[@]}"; do
  zip -qrX "$OUT/$skill.zip" "$skill" -x '.*' '*/.*' || die "Cannot zip $skill"
done
zip -qrX "$OUT/smileagile-skills.zip" "${skills[@]}" -x '.*' '*/.*' || die "Cannot zip the skills"

echo "${#skills[@]} skills zipped into $OUT"
