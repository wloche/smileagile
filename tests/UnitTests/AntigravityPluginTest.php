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
 * Marketplace's rules `agy plugin validate --strict` checks, for CI (without agy)
 *
 * @package Tests\UnitTests
 */
class AntigravityPluginTest extends UnitTest
{

    /** @var string The plugin's sources */
    private const PLUGIN = __DIR__ . '/../../plugins/antigravity';

    /** @var string The skills, copied in */
    private const SKILLS = __DIR__ . '/../../skills';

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
