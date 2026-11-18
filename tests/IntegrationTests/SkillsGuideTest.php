<?php
/**
 * Class SkillsGuideTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class SkillsGuideTest
 *
 * The agent skills' guide (`/views/guest/documentation/Skills-StepByStep`): its sections, its downloads (all the skills,
 * each one, versioned by asset()) and their stable address; linked back and forth with the other guides, the
 * documentation and the home
 *
 * @package Tests\IntegrationTests
 */
class SkillsGuideTest extends IntegrationTest
{

    /** @var string The guide */
    private const GUIDE = '/views/guest/documentation/Skills-StepByStep';

    /**
     * Its sections, its downloads: every skill of skills/, and all of them
     */
    #[Test]
    public function guide(): void
    {
        $page = self::page(self::GUIDE);

        foreach (['what-it-is', 'download', 'install', 'use', 'privacy', 'troubleshooting'] as $section) {
            $this->assertStringContainsString('<section class="box docs-section" id="' . $section . '">', $page, $section);
        }

        $asset = new \Core\Twig\AssetExtension();
        $this->assertStringContainsString('href="' . $asset->asset('/assets/skills/smileagile-skills.zip') . '" download', $page);
        foreach (glob(dirname(__DIR__, 2) . '/skills/*/SKILL.md') as $file) {
            $skill = basename(dirname($file));
            $this->assertStringContainsString('href="' . $asset->asset("/assets/skills/$skill.zip") . '" download', $page, $skill);
            $this->assertStringContainsString("<code>$skill</code>", $page, "$skill: described");
        }
        $this->assertStringContainsString('http://localhost/skills.zip', $page, 'The stable address');

        //--- Back to the documentation, to the AI assistants' guide
        $this->assertStringContainsString('href="/views/guest/documentation"', $page);
        $this->assertStringContainsString('href="/views/guest/documentation/MCP-StepByStep"', $page);
    }

    /**
     * Linked from the home, the documentation and the other guides
     */
    #[Test]
    public function linkedFrom(): void
    {
        foreach (['/', '/views/guest/documentation', '/views/guest/documentation/MCP-StepByStep', '/views/guest/documentation/ScrumMaster-StepByStep'] as $path) {
            $this->assertStringContainsString('href="' . self::GUIDE . '"', self::page($path), $path);
        }
    }

    /**
     * @param string $path
     *
     * @return string A guest's page
     */
    private static function page(string $path): string
    {
        return (string) (new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]))->get($path)->getBody();
    }

}
