<?php
/**
 * Class SkillsZipTest
 *
 * @package Tests\IntegrationTests
 */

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
     * `/skills.zip`: the current version's zip, not cached (a release changes it)
     */
    #[Test]
    public function stableAddress(): void
    {
        $response = (new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false]))->get('/skills.zip');

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals((new \Core\Twig\AssetExtension())->asset(ViewsController::SKILLS_ZIP), $response->getHeaderLine('Location'));
        $this->assertEquals('no-cache', $response->getHeaderLine('Cache-Control'), 'Not the guest pages\' day');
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
