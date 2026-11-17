<?php
/**
 * Writes the reference definitions at the bottom of CHANGELOG.md, so its headings (`[Unreleased]`, `[1.6.x]`) and its
 * issues (`[#1071]`) are links on GitHub
 *
 * - `[Unreleased]`: compared from the last tag to HEAD, what's merged since
 * - A series `[X.Y.x]`: compared from the previous series' last tag to its own last tag; tagged, but the previous
 *   series not: its tag; no tag: its milestone (the section's first milestone link)
 * - The current version (Env::getVersion()) counts as its series' last tag, even before it's tagged: run it for the
 *   release commit, `release-tag.sh` then tags it
 * - The tags as they are: `v0.24` (2 parts), `V0.8`, `v1.6.1`; no tag invented, the pre-releases (`-alpha`) left out
 *
 * Usage, from the repository (git and php needed):
 *   php scripts/source/changelog-links.php           # rewrites the definitions
 *   php scripts/source/changelog-links.php --check   # exit 1 if they're not up to date
 */

declare(strict_types=1);

require __DIR__ . '/../../src/classes/Core/Env.php';

const REPOSITORY = 'https://github.com/wloche/team_happiness_service';

$file = __DIR__ . '/../../CHANGELOG.md';
$check = in_array('--check', $argv, true);

$changelog = file_get_contents($file);
if ($changelog === false) {
    fwrite(STDERR, "Cannot read $file" . PHP_EOL);
    exit(1);
}

//--- The content, without the definitions at its end (the previous run's)
$lines = explode("\n", rtrim($changelog));
while ($lines && (trim(end($lines)) === '' || preg_match('/^\[[^\]]+\]: https?:\/\/\S+$/', end($lines)))) {
    array_pop($lines);
}
$content = implode("\n", $lines);

//--- The tags: a series (X.Y) => its last tag
exec('git -C ' . escapeshellarg(dirname($file)) . ' tag', $tags, $status);
if ($status !== 0) {
    fwrite(STDERR, "Cannot list the git tags" . PHP_EOL);
    exit(1);
}
$current = \Core\Env::getVersion();
$tags[] = 'v' . $current;
$lastTags = [];
foreach ($tags as $tag) {
    if (!preg_match('/^[vV](\d+)\.(\d+)(?:\.(\d+))?$/', trim($tag), $m)) {
        continue;
    }
    $series = $m[1] . '.' . $m[2];
    $patch = (int) ($m[3] ?? 0);
    if (!isset($lastTags[$series]) || $patch > $lastTags[$series][1]) {
        $lastTags[$series] = [trim($tag), $patch];
    }
}

//--- The series, newest first, with their first milestone
preg_match_all('/^## \[(\d+\.\d+)\.x\][^\n]*\n(?:(?!## )[^\n]*\n)*?[^\n]*\/milestone\/(\d+)|^## \[(\d+\.\d+)\.x\]/m', $content, $headings, PREG_SET_ORDER);
$series = [];
foreach ($headings as $heading) {
    $version = ($heading[1] ?? '') !== '' ? $heading[1] : $heading[3];
    $series[$version] = ($heading[2] ?? '') !== '' ? (int) $heading[2] : null;
}

$definitions = [];
$versions = array_keys($series);

//--- Unreleased: since the newest series' last tag
$lastTag = $versions ? ($lastTags[$versions[0]][0] ?? null) : null;
if (preg_match('/^## \[Unreleased\]/m', $content) && $lastTag !== null) {
    $definitions[] = '[Unreleased]: ' . REPOSITORY . "/compare/$lastTag...HEAD";
}

foreach ($versions as $i => $version) {
    $tag = $lastTags[$version][0] ?? null;
    $previous = $versions[$i + 1] ?? null;
    $previousTag = $previous !== null ? ($lastTags[$previous][0] ?? null) : null;
    if ($tag !== null && $previousTag !== null) {
        $url = REPOSITORY . "/compare/$previousTag...$tag";
    } elseif ($tag !== null) {
        $url = REPOSITORY . "/releases/tag/$tag";
    } elseif ($series[$version] !== null) {
        $url = REPOSITORY . '/milestone/' . $series[$version];
    } else {
        fwrite(STDERR, "[$version.x]: no tag, no milestone, left unlinked" . PHP_EOL);
        continue;
    }
    $definitions[] = "[$version.x]: $url";
}

//--- The issues, newest first
preg_match_all('/\[#(\d+)\]/', $content, $issues);
$numbers = array_unique(array_map('intval', $issues[1]));
rsort($numbers);
foreach ($numbers as $number) {
    $definitions[] = "[#$number]: " . REPOSITORY . "/issues/$number";
}

$result = $content . "\n\n" . implode("\n", $definitions) . "\n";

if ($check) {
    if ($result !== $changelog) {
        fwrite(STDERR, "CHANGELOG.md: its links are not up to date, run php scripts/source/changelog-links.php" . PHP_EOL);
        exit(1);
    }
    echo "CHANGELOG.md: its links are up to date" . PHP_EOL;
    exit(0);
}

file_put_contents($file, $result);
printf("CHANGELOG.md: %d versions, %d issues linked (current version: %s)" . PHP_EOL, count($versions), count($numbers), $current);
