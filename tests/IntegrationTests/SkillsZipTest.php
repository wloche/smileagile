<?php
/**
 * Class SkillsZipTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Guest\ViewsController;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class SkillsZipTest
 *
 * The agent skills to download:
 * - scripts/source/skills-zip.sh: smileagile-skills.zip (all of them, each skill's folder at the zip's root) and one zip
 *   per skill; their SKILL.md as in skills/, the README left out
 * - `/skills.zip`: a stable address, redirected to the current version's zip (versioned by asset()), not cached
 * - The zips served where `/skills.zip` and the skills' guide link them: the release's (UAT), not only the sources'
 *
 * @package Tests\IntegrationTests
 */
class SkillsZipTest extends IntegrationTest
{

    /**
     * The zips built from skills/: their entries, their content
     */
    #[Test]
    public function zips(): void
    {
        $root = dirname(__DIR__, 2);
        if (!is_dir($root . '/skills')) {
            $this->markTestSkipped('The skills sources (skills/, scripts/source/): not in a release zip');
        }
        $out = sys_get_temp_dir() . '/skills-zip-test-' . bin2hex(random_bytes(4));
        exec('bash ' . escapeshellarg($root . '/scripts/source/skills-zip.sh') . ' ' . escapeshellarg($out) . ' 2>&1', $output, $code);
        try {
            $this->assertEquals(0, $code, implode("\n", $output));

            $skills = array_map('basename', array_map('dirname', glob($root . '/skills/*/SKILL.md')));
            $this->assertNotEmpty($skills);
            $files = array_map('basename', glob($out . '/*.zip'));
            sort($files);
            $expected = array_merge(array_map(fn (string $skill) => "$skill.zip", $skills), ['smileagile-skills.zip']);
            sort($expected);
            $this->assertEquals($expected, $files, 'One zip per skill, and all of them');

            //--- All of them: each skill's folder at the root, its SKILL.md as in skills/; no README
            $all = self::entries($out . '/smileagile-skills.zip');
            foreach ($skills as $skill) {
                $this->assertEquals(file_get_contents("$root/skills/$skill/SKILL.md"), $all["$skill/SKILL.md"] ?? null, $skill);
            }
            $this->assertEquals([], array_filter(array_keys($all), fn (string $entry) => !in_array(strtok($entry, '/'), $skills, true)), 'Only the skills\' folders');
            $this->assertArrayNotHasKey('README.md', $all);

            //--- One skill: its folder only
            foreach ($skills as $skill) {
                $one = self::entries("$out/$skill.zip");
                $this->assertEquals([$skill], array_values(array_unique(array_map(fn (string $entry) => strtok($entry, '/'), array_keys($one)))), $skill);
                $this->assertArrayHasKey("$skill/SKILL.md", $one);
            }
        } finally {
            array_map('unlink', glob($out . '/*'));
            @rmdir($out);
        }
    }

    /**
     * `/skills.zip`: the current version's zip, not cached (a release changes it); the zip served there, all the skills
     */
    #[Test]
    public function stableAddress(): void
    {
        self::skipWithoutZips();
        $response = self::client()->get('/skills.zip');

        $this->assertEquals(302, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        $this->assertEquals((new \Core\Twig\AssetExtension())->asset(ViewsController::SKILLS_ZIP), $location);
        $this->assertEquals('no-cache', $response->getHeaderLine('Cache-Control'), 'Not the guest pages\' day');

        //--- The zip there: each skill's folder at the root, with its SKILL.md
        $entries = $this->served($location);
        $skills = array_values(array_unique(array_map(fn (string $entry) => strtok($entry, '/'), array_keys($entries))));
        $this->assertNotEmpty($skills, $location);
        foreach ($skills as $skill) {
            $this->assertArrayHasKey("$skill/SKILL.md", $entries, $location);
        }
    }

    /**
     * The skills' guide: its links to the zips, all of them served (the release's versioned folder)
     */
    #[Test]
    public function guideLinks(): void
    {
        self::skipWithoutZips();
        $page = (string) self::client()->get('/views/guest/documentation/Skills-StepByStep')->getBody();
        preg_match_all('#href="(/assets/skills/[^"]+\.zip[^"]*)"#', $page, $matches);
        $links = array_map('html_entity_decode', $matches[1]);
        $this->assertGreaterThan(1, count($links), 'All the skills, and one zip per skill');

        foreach ($links as $link) {
            $entries = $this->served($link);
            $name = basename(parse_url($link, PHP_URL_PATH), '.zip');
            if ($name === basename(ViewsController::SKILLS_ZIP, '.zip')) {
                continue;
            }
            //--- One skill: its folder only, with its SKILL.md
            $this->assertEquals([$name], array_values(array_unique(array_map(fn (string $entry) => strtok($entry, '/'), array_keys($entries)))), $link);
            $this->assertArrayHasKey("$name/SKILL.md", $entries, $link);
        }
    }

    /**
     * A zip served by the site: 200, a zip; its entries
     *
     * @param string $address
     *
     * @return array<string, string>
     */
    private function served(string $address): array
    {
        $response = self::client()->get($address);
        $this->assertEquals(200, $response->getStatusCode(), $address);
        $this->assertEquals('application/zip', $response->getHeaderLine('Content-Type'), $address);

        $file = tempnam(sys_get_temp_dir(), 'skills-zip-test-');
        try {
            file_put_contents($file, (string) $response->getBody());
            $entries = self::entries($file);
        } finally {
            unlink($file);
        }
        $this->assertNotEmpty($entries, "$address: a zip");

        return $entries;
    }

    /**
     * In dev, the zips are built by hand (scripts/source/skills-zip.sh public/assets/skills); a release builds them
     */
    private static function skipWithoutZips(): void
    {
        if (\Core\Env::isDev() && !is_file(dirname(__DIR__, 2) . '/public' . ViewsController::SKILLS_ZIP)) {
            self::markTestSkipped('The skills\' zips: not built (scripts/source/skills-zip.sh public/assets/skills)');
        }
    }

    /**
     * The site, from the machine itself; the redirects not followed
     *
     * @return Client
     */
    private static function client(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]);
    }

    /**
     * A zip's entries: its files' content, by name
     *
     * @param string $file
     *
     * @return array<string, string>
     */
    private static function entries(string $file): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($file) !== true) {
            return [];
        }
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!str_ends_with($name, '/')) {
                $entries[$name] = $zip->getFromIndex($i);
            }
        }
        $zip->close();

        return $entries;
    }

}
