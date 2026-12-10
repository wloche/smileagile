<?php
/**
 * Class AntigravityPluginTest
 *
 * @package Tests\UnitTests
 */

declare(strict_types=1);

namespace Tests\UnitTests;

use PHPUnit\Framework\Attributes\Test;
use Tests\Core\UnitTest;

/**
 * Class AntigravityPluginTest
 *
 * The Antigravity plugin's sources (plugins/antigravity, assembled by scripts/source/antigravity-plugin.sh): the
 * Marketplace's rules `agy plugin validate --strict` checks, for CI (without agy); and its build, committed in
 * dist/antigravity (installed from the repository's address), in step with them
 *
 * @package Tests\UnitTests
 */
class AntigravityPluginTest extends UnitTest
{

    /** @var string The plugin's sources */
    private const PLUGIN = __DIR__ . '/../../plugins/antigravity';

    /** @var string The skills, copied in */
    private const SKILLS = __DIR__ . '/../../skills';

    /** @var string The built plugin, committed: `./scripts/source/antigravity-plugin.sh dist/antigravity` */
    private const BUILT = __DIR__ . '/../../dist/antigravity/smileagile';

    /**
     * The manifest: the Marketplace's fields and their constraints
     */
    #[Test]
    public function theManifest(): void
    {
        $plugin = self::json('plugin.json');

        $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $plugin['name'], 'Kebab-case');
        foreach (['displayName', 'description', 'logo', 'author', 'suggestedPrompts'] as $field) {
            $this->assertNotEmpty($plugin[$field] ?? null, "The Marketplace's: $field");
        }
        $this->assertArrayNotHasKey('version', $plugin, "The service's, set by antigravity-plugin.sh: none in the source");
        $this->assertDoesNotMatchRegularExpression('/^(antigravity|gemini|claude|cursor)/i', $plugin['name'] . ' ' . $plugin['displayName']);
        $length = mb_strlen($plugin['description']);
        $this->assertTrue($length >= 120 && $length <= 160, "The description: 120 to 160 characters ($length)");
        $this->assertLessThanOrEqual(3, count($plugin['suggestedPrompts']));
        $this->assertFileExists(self::PLUGIN . '/' . $plugin['logo'], 'A bundled logo');
        $this->assertStringStartsWith('https://', $plugin['author']['url']);
        $this->assertStringStartsWith('https://', $plugin['homepage']);
        $this->assertSame('https://github.com/wloche/smileagile', $plugin['repository'] ?? null, 'Where it is installed from');
        $this->assertFileExists(self::PLUGIN . '/README.md');
    }

    /**
     * The MCP server: production's, without an OAuth client (Antigravity's Client ID Metadata Document instead)
     */
    #[Test]
    public function theMcpServer(): void
    {
        $servers = self::json('mcp_config.json')['mcpServers'];

        $this->assertSame(['smileagile'], array_keys($servers));
        $this->assertSame(['url' => 'https://www.smileagile.io/mcp'], $servers['smileagile'], 'No oauth, no header: CIMD');
    }

    /**
     * The skills copied in: each SKILL.md's name its folder's, a description of 1,024 characters at most
     */
    #[Test]
    public function theSkills(): void
    {
        $skills = glob(self::SKILLS . '/*/SKILL.md') ?: [];
        $this->assertNotEmpty($skills);
        foreach ($skills as $path) {
            $folder = basename(dirname($path));
            $this->assertSame(1, preg_match('/\A---\n(.*?)\n---\n/s', (string) file_get_contents($path), $match), "$folder: a frontmatter");
            $this->assertSame(1, preg_match('/^name:\s*(\S+)\s*$/m', $match[1], $name), "$folder: a name");
            $this->assertSame($folder, $name[1], 'The name, its folder');
            $this->assertSame(1, preg_match('/^description:\s*(.+)$/m', $match[1], $description), "$folder: a description");
            $this->assertLessThanOrEqual(1024, mb_strlen(trim($description[1])), "$folder: its description");
        }
    }

    /**
     * The committed build: the sources as they are, the skills, the service's version; nothing else. Out of step when
     * a skill, a source or the version changed without a rebuild
     */
    #[Test]
    public function theBuiltPlugin(): void
    {
        $rebuild = 'Rebuilt by ./scripts/source/antigravity-plugin.sh dist/antigravity';
        $this->assertDirectoryExists(self::BUILT, $rebuild);

        //--- The manifest: the source's, with the service's version
        $built = json_decode((string) file_get_contents(self::BUILT . '/plugin.json'), true);
        $this->assertIsArray($built);
        $this->assertSame(\Core\Env::getVersion(), $built['version'] ?? null, "The service's version. $rebuild");
        unset($built['version']);
        $this->assertSame(self::json('plugin.json'), $built, "The manifest. $rebuild");

        //--- The other files: the sources', then the skills'
        $expected = [];
        foreach (self::files(self::PLUGIN) as $file) {
            $expected[$file] = self::PLUGIN . '/' . $file;
        }
        foreach (glob(self::SKILLS . '/*/SKILL.md') ?: [] as $path) {
            $expected['skills/' . basename(dirname($path)) . '/SKILL.md'] = $path;
        }
        unset($expected['plugin.json']);
        ksort($expected);

        $files = array_values(array_diff(self::files(self::BUILT), ['plugin.json']));
        $this->assertSame(array_keys($expected), $files, "The files. $rebuild");
        foreach ($expected as $file => $source) {
            $this->assertFileEquals($source, self::BUILT . '/' . $file, "$file. $rebuild");
        }
    }

    /**
     * A folder's files, their paths relative to it, sorted
     *
     * @param string $folder
     *
     * @return list<string>
     */
    private static function files(string $folder): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $files[] = substr($file->getPathname(), strlen($folder) + 1);
        }
        sort($files);

        return $files;
    }

    /**
     * A JSON file of the plugin
     *
     * @param string $file
     *
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $json = json_decode((string) file_get_contents(self::PLUGIN . '/' . $file), true);
        self::assertIsArray($json, $file);

        return $json;
    }

}
