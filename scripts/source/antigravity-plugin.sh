#!/bin/bash
# The Antigravity plugin (agy, the App, the IDE): SmileAgile's MCP server and its agent skills, in one folder
# - plugins/antigravity/: its manifest (plugin.json), its MCP server (mcp_config.json, no OAuth client: Antigravity
#   connects with its Client ID Metadata Document), its README and its logo
# - skills/<name>/SKILL.md: the skills, as for their zips (skills-zip.sh), copied in
# - its version: the service's (Core\Env), set here only (none in plugin.json's source): the plugin ships with the
#   service's skills and server, released with it
# Then checked with `agy plugin validate --strict` when agy is installed.
#
# Usage: ./scripts/source/antigravity-plugin.sh <folder> [MCP server URL]
# - <folder>/smileagile: the plugin, rebuilt from scratch; dist/antigravity the committed one, installed by its address
#   (`agy plugin install https://github.com/wloche/smileagile/tree/main/dist/antigravity/smileagile`): rebuilt when a
#   skill, a source or the version changes (AntigravityPluginTest fails until then, release-tag.sh warns)
# - the MCP server URL: production's by default; f.e. http://localhost:8080/mcp to try it on the dev stack
#   (`agy plugin install <folder>/smileagile`)

die() {
  printf '%s\n' "FATAL ERROR: $* (status $?)" 1>&2
  exit 1
}

[ $# -ge 1 ] && [ $# -le 2 ] || die "Usage: $0 <folder> [MCP server URL]"
command -v php >/dev/null || die "php not found"

ROOT=$(cd "$(dirname "$0")/../.." && pwd) || die "Cannot find the repository"
mkdir -p "$1" || die "Cannot create $1"
OUT="$(cd "$1" && pwd)/smileagile" || die "Cannot change dir to $1"
case "$OUT" in "$ROOT"/plugins/*|"$ROOT"/skills/*) die "Not inside the plugin's or the skills' sources" ;; esac

#--- Rebuilt from scratch: a skill removed leaves nothing behind
rm -rf "$OUT"
mkdir -p "$OUT/skills" || die "Cannot create $OUT"
cp -R "$ROOT/plugins/antigravity/." "$OUT/" || die "Cannot copy the plugin's sources"

count=0
for folder in "$ROOT"/skills/*/; do
  skill=$(basename "$folder")
  [ -f "${folder}SKILL.md" ] || continue
  mkdir -p "$OUT/skills/$skill" && cp "${folder}SKILL.md" "$OUT/skills/$skill/" || die "Cannot copy $skill"
  count=$((count + 1))
done
[ $count -gt 0 ] || die "No skill in skills/"

#--- The service's version; the MCP server's URL if given
php -r '
  require $argv[1] . "/src/classes/Core/Env.php";
  [$manifest, $config, $url] = [$argv[2] . "/plugin.json", $argv[2] . "/mcp_config.json", $argv[3]];
  $plugin = json_decode(file_get_contents($manifest), true);
  //--- After the display name, as the docs order it
  $at = array_search("displayName", array_keys($plugin), true) + 1;
  $plugin = array_slice($plugin, 0, $at) + ["version" => \Core\Env::getVersion()] + array_slice($plugin, $at);
  file_put_contents($manifest, json_encode($plugin, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
  if ($url !== "") {
      $mcp = json_decode(file_get_contents($config), true);
      $mcp["mcpServers"]["smileagile"]["url"] = $url;
      file_put_contents($config, json_encode($mcp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
  }
' "$ROOT" "$OUT" "${2:-}" || die "Cannot set the version"

echo "The plugin, $count skills: $OUT"

#--- Checked as the Marketplace does
if command -v agy >/dev/null; then
  agy plugin validate --strict "$OUT" || die "agy plugin validate failed"
else
  echo "agy not found: not validated (agy plugin validate --strict $OUT)"
fi
