<?php
/**
 * Class SkillsTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class SkillsTest
 *
 * The agent skills (`skills/<name>/SKILL.md`, skills/README.md): the standard layout (a folder per skill, its `name` the
 * folder's, a `description`), all listed in the README; and the MCP server's names they use exist: its tools, their
 * parameters, its prompts. A tool renamed or removed: a skill to update.
 *
 * @package Tests\IntegrationTests
 */
class SkillsTest extends IntegrationTest
{
    use McpClientTrait;

    /** User Id to be used for the tests */
    protected ?int $userId = 1;

    /** @var string[] The names a skill may quote besides the server's tools, parameters and prompts: their output's fields */
    private const OUTPUT_FIELDS = ['untrusted_voter_comments', 'valid_from'];

    /**
     * The skills' sources: in the repository, not in a release zip (its zips only, public/assets/skills/)
     */
    #[Before]
    public function sources(): void
    {
        if (!is_dir(self::dir())) {
            $this->markTestSkipped('The skills sources (skills/): not in a release zip');
        }
    }

    /**
     * Each skill: its folder, its SKILL.md, its front matter; listed in the README
     */
    #[Test]
    public function layout(): void
    {
        $skills = self::skills();
        $this->assertNotEmpty($skills);
        $readme = (string) file_get_contents(self::dir() . '/README.md');

        foreach ($skills as $name => $content) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name, 'Lowercase, hyphens');
            $this->assertLessThanOrEqual(64, strlen($name), $name);

            $this->assertMatchesRegularExpression('/^---\n(.*?)\n---\n/s', $content, "$name: its front matter");
            preg_match('/^---\n(.*?)\n---\n/s', $content, $matches);
            preg_match('/^name: *(.+)$/m', $matches[1], $skillName);
            preg_match('/^description: *(.+)$/m', $matches[1], $description);
            $this->assertEquals($name, trim($skillName[1] ?? ''), "$name: its name, the folder's");
            $this->assertNotEmpty(trim($description[1] ?? ''), "$name: its description");
            $this->assertLessThanOrEqual(1024, strlen(trim($description[1])), "$name: its description, 1024 characters at most");
            $this->assertDoesNotMatchRegularExpression('/[<>]/', $description[1], "$name: no tag in its description");

            $this->assertStringContainsString("($name/SKILL.md)", $readme, "$name: listed in the README");
        }
    }

    /**
     * The names of the MCP server a skill quotes (`snake_case`, in backquotes): its tools, their parameters, its prompts
     */
    #[Test]
    public function mcpNames(): void
    {
        $token = $this->createAccessToken('skills-test', 'write');
        try {
            $session = $this->mcpSession($token['token']);
            $tools = $this->mcpRequest($token['token'], $session, 'tools/list')['result']['tools'];
            $prompts = $this->mcpRequest($token['token'], $session, 'prompts/list')['result']['prompts'];
        } finally {
            $this->revokeAccessToken($token);
        }

        $known = self::OUTPUT_FIELDS;
        foreach ($tools as $tool) {
            $known[] = $tool['name'];
            $known = array_merge($known, array_keys($tool['inputSchema']['properties'] ?? []));
        }
        foreach ($prompts as $prompt) {
            $known[] = $prompt['name'];
            $known = array_merge($known, array_column($prompt['arguments'] ?? [], 'name'));
        }

        foreach (self::skills() as $name => $content) {
            preg_match_all('/`([a-z]+(?:_[a-z]+)+)(?:\(([^`)]*)\))?/', $content, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $this->assertContains($match[1], $known, "$name: `{$match[1]}` is not the MCP server's");
                foreach (array_filter(array_map('trim', explode(',', $match[2] ?? ''))) as $argument) {
                    $argument = strtok($argument, ' ');
                    $this->assertContains($argument, $known, "$name: `{$match[1]}({$argument})` is not the MCP server's");
                }
            }
        }
    }

    /**
     * @return string The skills' folder
     */
    private static function dir(): string
    {
        return dirname(__DIR__, 2) . '/skills';
    }

    /**
     * @return array<string, string> Each skill's SKILL.md, by its folder's name
     */
    private static function skills(): array
    {
        $skills = [];
        foreach (glob(self::dir() . '/*', GLOB_ONLYDIR) as $folder) {
            $file = $folder . '/SKILL.md';
            $skills[basename($folder)] = is_file($file) ? (string) file_get_contents($file) : '';
        }

        return $skills;
    }

}
